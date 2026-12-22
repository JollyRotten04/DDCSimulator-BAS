package com.ddc;

/* Simulation of a Rudimentary Building Automation System Direct Digital Control (DDC) System that implements Priority Checking 
and is capable of Safety Interlock Logic for dynamic control of building edge-devices */

// Test Cases:
// 1. Normal Operation: Room temperature starts at 70°F, fan should turn on when temperature exceeds 74°F and turn off when it drops below 70°F.
// 2. Smoke Alarm Activation: When the smoke alarm is activated, the fan should turn off immediately regardless of the room temperature.
// 3. Sensor Failure: If the room temperature sensor fails (e.g., reports an out-of-bounds value), the system should trigger a sensor failure alarm and turn on the fan as a safety measure.
// 4. Fan Failure: If the fan fails to turn on while startFan variable is active for two consecutive cycles, the system should trigger a fan failure alarm and turn off the fan.   
// Key Terms:
// 1. DDC (Direct Digital Control): A type of control system that uses digital processors to manage building systems.
// 2. VAV (Variable Air Volume): A type of HVAC system that varies the airflow at a constant temperature to maintain desired room conditions.
// 3. Safety Interlock Logic: Control logic that prioritizes safety conditions over normal operation to prevent hazardous situations.
// 4. Hysteresis: The ability of the system to respond based on its previous values or history, often used to prevent rapid cycling (short-cycling) of equipment.
// Library Imports for communicating with the Direct Digital Control (DDC) System Dashboard
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.security.cert.X509Certificate;

import javax.net.ssl.SSLContext;
import javax.net.ssl.TrustManager;
import javax.net.ssl.X509TrustManager;

import redis.clients.jedis.Jedis;

public class DDCSimulator {

    // Initial values
    public static boolean startFan = false; // Flagger for fan to start or stop
    public static double roomTemperatureF = 72;
    public static double targetTemperatureF = 72; // Target temperature for Variable Air Volume (VAV) control
    public static double fanSpeed = 0; // Fan speed percentage (0.2 (20%) - 1 (100%)) for Variable Air Volume (VAV) control
    public static boolean fanRunning = false; // Flagger to check if fan is actually running
    public static boolean coolingValveOn = false; // Flagger to check if cooling valve is active
    public static double valvePosition = 0; // Valve position percentage (0.2 (20%) - 1.0 (100%))
    public static double temperatureOutside = 70; // Keeps track of temperature outside for decision to use instead of chilled water to save energy
    public static boolean damperOpen = false; // Flagger to check if outdoor dampers are open or not
    public static double outdoorDampersPosition = 0; // Dampers for outdoor cool air to come in if it's cold outside (0 (0%) - 1 (100%))
    public static double relativeHumidity = 5; // Keeps track of the relative humidity within the room, also use sensor failure if either 0% or 100%. Starts at 50%
    public static double outdoorHumidity = 55; // Keeps track of the outdoor humidity level for dampers
    public static double dewPoint = 0; // Keeps track of the dew point
    public static int peopleInRoom = 10; // Keeps track of the number of the people in the room
    public static boolean humidifierRunning = false; // For keeping track of the humidifier to run when relative humidity drops below a certain threshold (less than 30%)
    public static boolean dehumidificationMode = false; // Used for reheating when temperature drops below a certain threshold during the dehumidification process
    public static double indoorCO2Levels = 400; // In parts per million (PPM), used as a baseline

    // Alarm Flags
    public static boolean smokeAlarm = false;
    public static boolean fanFailureAlarm = false;
    public static boolean sensorFailureAlarm = false;
    public static boolean moldAlarm = false; // Alarm for mold risk (above 70% for more than 45 minutes)

    // Component (For keeping track of component status for dashboard)
    public static boolean pipeBurst = false;
    public static boolean pipeFrozen = false;
    public static boolean beltSnapped = false;

    // Constants
    public static int minOffOnCycles = 3; // Minimum number of cycles to wait before turning the fan on or off to prevent short-cycling
    public static double fullSpeedOffset = 8; // Degrees above target at which cooling demand reaches 100% (80F at the default 72F target)
    public static double startOffset = 2; // Degrees above target at which the fan may start (74F at the default 72F target)
    public static double outdoorCO2Levels = 400; // In parts per million (PPM), used as a baseline

    // Manual Overrides from Dashboard
    public static boolean manualSupplyFanOverride = false;
    public static double manualSupplyFanSpeed = 0; // Fan speed (0 - 1) used while the fan override is active
    public static boolean manualCoolingValveOverride = false;
    public static boolean manualOutdoorDampersOverride = false;
    public static double manualCoolingValvePosition = 0; // Valve position (0 - 1) used while the valve override is active
    public static double manualOutdoorDampersPosition = 0; // Damper position (0 - 1) used while the damper override is active

    // Alarm simulation from Dashboard
    public static boolean simulateSensorFailure = false;
    public static boolean fanFailureDetected = false; // Latched once the fan fails to start, so the fan is not retried automatically

    private static final String DASHBOARD_URL =
        System.getenv().getOrDefault("DASHBOARD_URL", "https://gui.test/api/ahu/update");

    // For Redis caching, establishing two-way communication between the simulator and the dashboard (e.g., for receiving manual overrides from the dashboard)
    static Jedis jedis = new Jedis("localhost", 6379);

    public static int i = 0;

    // State class to keep track of cycles 
    public static class SystemState {

        public int i = 0; // Cycle counter for fan failure detection
        public int minCycleCounter = 0; // Cycles left before automatic control may start or stop the fan again
        public boolean lastStartFan = false; // Fan command from the previous cycle, used to detect a change
        public int humidifierCycleCounter = 0;
    }

    // Helper method to read a value from Redis with a fallback default
    public static double getRedisDouble(String key, double defaultValue) {
        String value = jedis.get(key);
        return (value != null) ? Double.parseDouble(value) : defaultValue;
    }

    public static boolean getRedisBoolean(String key, boolean defaultValue) {
        String value = jedis.get(key);
        if (value == null) return defaultValue;
        return value.equals("1") || value.equalsIgnoreCase("true");
    }

    public static void toggleFan(DDCSimulator.SystemState state) throws InterruptedException {

        // Make the necessary computations for cooling demand first
        double coolingNeeded = (roomTemperatureF - targetTemperatureF) / fullSpeedOffset;

        coolingNeeded = Math.max(0.0, Math.min(1.0, coolingNeeded));

        double co2DamperDemand = (indoorCO2Levels - 800) / (1200 - 800);
        co2DamperDemand = Math.max(0.0, Math.min(1.0, co2DamperDemand));

        // Damper listens to which has more demand
        outdoorDampersPosition = Math.max(coolingNeeded, co2DamperDemand);

        // Valve Position Control Logic for Dynamic Adjustment based on cooling needed
        if (coolingNeeded > 0 && !smokeAlarm && !fanFailureAlarm) {
            if (outdoorHumidity > 80) {
                // But if CO2 is dangerous (>1500), we override the lockout to save lives
                if (indoorCO2Levels > 1500) {
                    outdoorDampersPosition = 0.5; // Force 50% air despite humidity
                } else {
                    outdoorDampersPosition = 0.1; // Standard humidity lockout
                }
                valvePosition = coolingNeeded; // Use chilled water since dampers are limited
            } else if (temperatureOutside < 65) {
                valvePosition = 0; // Use free cooling
            } // Outside air is cool but humid (lockout) or it's just hot outside
            else {
                // We can't use outside air even if it's cool, so we MUST use the chilled water valve
                valvePosition = coolingNeeded;

                // Maintain 10% dampers for fresh air to flush out CO2
                outdoorDampersPosition = 0.1;
            }
        } else {
            outdoorDampersPosition = (peopleInRoom > 0) ? 0.1 : 0;
            valvePosition = 0;
        }

        // Apply manual positions from the dashboard, safety alarms below still take priority
        if (manualCoolingValveOverride) {
            valvePosition = manualCoolingValvePosition;
        }
        if (manualOutdoorDampersOverride) {
            outdoorDampersPosition = manualOutdoorDampersPosition;
        }

        // The check is negated so that an invalid (NaN) reading also counts as a failure
        sensorFailureAlarm = simulateSensorFailure || !(roomTemperatureF >= 40 && roomTemperatureF <= 110);

        // Temporal Logic: count down the short-cycling lock. Only automatic starts and stops wait for it,
        // safety alarms and manual control act immediately
        if (state.minCycleCounter > 0) {
            state.minCycleCounter--;
        }
        boolean fanLocked = state.minCycleCounter > 0;

        // Check the alarms first (highest priority)
        // Smoke Alarm and/or Fan Failure Alarm: nothing below may turn the fan back on
        if (smokeAlarm || fanFailureAlarm) {
            startFan = false;
            dehumidificationMode = false;
            humidifierRunning = false;
            valvePosition = 0;
        } else {
            if (relativeHumidity < 30) {
                if (state.humidifierCycleCounter >= minOffOnCycles && fanRunning) {
                    humidifierRunning = true;
                    dehumidificationMode = false;
                    state.humidifierCycleCounter = 0;
                } else {
                    state.humidifierCycleCounter++;
                }
            } else if (relativeHumidity >= 40 && relativeHumidity < 60) {

                // Turn off dehumidification mode once relative humidity reaches a safe range
                if (relativeHumidity <= 50) {
                    dehumidificationMode = false;
                }

                if (state.humidifierCycleCounter == minOffOnCycles) {
                    humidifierRunning = false;
                    state.humidifierCycleCounter = 0;
                }
            } else if (relativeHumidity > 60) {
                humidifierRunning = false;

                // Turn on the fan and cooling valve to dehumidify, unless the fan is under manual control or locked off
                if (!manualSupplyFanOverride && (startFan || !fanLocked)) {
                    startFan = true;
                    dehumidificationMode = true; // Activate dehumidification mode
                    if (!manualCoolingValveOverride) {
                        valvePosition = 1;
                    }
                }
            }

            // During dehumidification mode, enter reheating mode and fight against cooling to avoid dropping of temperature to extreme low
            if (dehumidificationMode) {
                roomTemperatureF += 5;
                relativeHumidity -= 3;
            }

            if (manualSupplyFanOverride) {
                // startFan was set from the dashboard, leave it alone
            } else if (sensorFailureAlarm) {
                startFan = true; // Better to have the fan on than off when the temperature is unknown
            } else if (!dehumidificationMode && !fanLocked) { // Normal Operation
                if (roomTemperatureF < targetTemperatureF && fanRunning) {
                    startFan = false;
                } else if ((roomTemperatureF > targetTemperatureF + startOffset && !fanRunning) && (valvePosition >= 0.5 || outdoorDampersPosition >= 0.5)) {
                    startFan = true;
                }
            }
        }

        // Any fan state change restarts the lock, so the fan holds its new state for at least minOffOnCycles cycles
        if (startFan != state.lastStartFan) {
            state.minCycleCounter = minOffOnCycles;
            state.lastStartFan = startFan;
        }

        // Variable Air Volume (VAV) Control Logic for Dynamic Fan Speed Adjustment (Outside the start and stop fan check logic so it always recomputes as the value of the temperature changes)
        if (!startFan) {
            fanSpeed = 0;
        } else if (manualSupplyFanOverride) {
            fanSpeed = manualSupplyFanSpeed;
        } else if (sensorFailureAlarm) {
            fanSpeed = 1; // Full speed for safety
        } else {
            fanSpeed = Math.max(0.2, Math.min(1.0, (roomTemperatureF - targetTemperatureF) / fullSpeedOffset)); // Assigns a minimum fan speed of 20% and maximum of 100% based on temperature difference
        }

        if (relativeHumidity >= 40) {
            if (state.humidifierCycleCounter == minOffOnCycles) {
                humidifierRunning = false; // Turn on humidifier if the relative humidity dips below 30%
            }
        }

        // If humidifier is turned on
        if (humidifierRunning) {
            relativeHumidity += 3;
        }

        // For simulation purposes, we can change beltSnapped to true to simulate a mechanical failure
        if (startFan && !beltSnapped) {
            fanRunning = true;
        } else {
            fanRunning = false;
        }

        // Hardware Validation for Fan, checks to see if the fan is supposed to be starting but isn't running, if this condition persists for two cycles, it triggers the Fan Failure Alarm
        if (startFan && !fanRunning) {
            state.i++; // Increment the "Failure to Start" timer
            if (state.i >= 2) {
                fanFailureDetected = true;
                fanFailureAlarm = true;
            }
        } else {
            state.i = 0; // Reset if the fan is successfully running or turned off
        }

        // Determine which source is open
        double coolingSource = 0;

        if (valvePosition > 0) {
            coolingSource = valvePosition;
        } else {
            coolingSource = outdoorDampersPosition;
        }

        // Check if fan is running or not and increment/decrement temperature accordingly
        if (fanRunning && coolingSource > 0) {
            roomTemperatureF -= (coolingSource > 0.0 ? (coolingSource * fanSpeed * 2.0) : 0); // Cooling effect proportional to fan speed (VAV control)
        } else {
            roomTemperatureF += 1;
        }

        if (relativeHumidity > 0) {
            relativeHumidity -= 1;
        }

        // Emulate natural generation of CO2 proportional to the number of people in the building
        indoorCO2Levels += peopleInRoom * 2;

        // CO2 flush to damper opening
        co2DamperDemand = Math.max(0.0, Math.min(1.0, co2DamperDemand));

        // Dampers take the highest demand (Cooling OR CO2)
        if (!manualOutdoorDampersOverride) {
            outdoorDampersPosition = Math.max(outdoorDampersPosition, co2DamperDemand);
        }

        // Washout logic 
        double currentExcess = indoorCO2Levels - 400.0;
        double currentReduction = currentExcess * (outdoorDampersPosition * fanSpeed * 5.0);
        indoorCO2Levels = Math.max(400.0, indoorCO2Levels - currentReduction); // Floor limit of 400ppm to emulate ambient CO2 levels

        // For testing purposes
        // if(i == 5){
        //     smokeAlarm = true;
        // }
        // else{
        //     i++;
        // }
        // Delay of 1 second to avoid rapid logging
        Thread.sleep(1000);
    }

    // For communicating with the dashboard, we can send POST requests with the current system data to update the dashboard in real-time
    public static void sendToDashboard(double temp, double fanSpeed, boolean fanRunning, boolean humidifierRunning, boolean dehumidificationMode, double temperatureOutside, double outdoorDampersPosition, double valvePosition, double relativeHumidity, double indoorCO2Levels) {
        try {
            // --- SSL BYPASS LOGIC FOR LOCAL DEVELOPMENT ---
            TrustManager[] trustAllCerts = new TrustManager[]{
                new X509TrustManager() {
                    public X509Certificate[] getAcceptedIssuers() {
                        return null;
                    }

                    public void checkClientTrusted(X509Certificate[] certs, String authType) {
                    }

                    public void checkServerTrusted(X509Certificate[] certs, String authType) {
                    }
                }
            };

            SSLContext sc = SSLContext.getInstance("SSL");
            sc.init(null, trustAllCerts, new java.security.SecureRandom());

            HttpClient client = HttpClient.newBuilder()
                    .sslContext(sc) // Tell the client to trust everyone" context
                    .build();
            // ----------------------------------------------

            // JSON has no NaN, so an invalid reading is sent as null
            String tempJson = Double.isFinite(temp) ? String.format("%.2f", temp) : "null";
            String json = String.format("{\"temp\": %s, \"fanSpeed\": %.2f, \"fanRunning\": %b, \"humidifierOn\": %b, \"dehumidificationMode\": %b, \"outdoorTempF\": %.2f, \"damperOpen\": %b, \"outdoorDampersPosition\": %.2f, \"valvePosition\": %.2f, \"coolingValveOpen\": %b, \"relativeHumidity\": %.2f, \"outdoorHumidity\": %.2f, \"indoorCO2Levels\": %.2f, \"pipeBurst\": %b, \"pipeFrozen\": %b, \"beltSnapped\": %b, \"smokeAlarm\": %b, \"fanFailureAlarm\": %b, \"sensorFailureAlarm\": %b, \"moldAlarm\": %b}", tempJson, fanSpeed, fanRunning, humidifierRunning, dehumidificationMode, temperatureOutside, damperOpen, outdoorDampersPosition * 100, valvePosition * 100, coolingValveOn, relativeHumidity, outdoorHumidity, indoorCO2Levels, pipeBurst, pipeFrozen, beltSnapped, smokeAlarm, fanFailureAlarm, sensorFailureAlarm, moldAlarm);

            HttpRequest request = HttpRequest.newBuilder()
                    .uri(URI.create(DASHBOARD_URL))
                    .header("Content-Type", "application/json")
                    .POST(HttpRequest.BodyPublishers.ofString(json))
                    .build();

            client.sendAsync(request, HttpResponse.BodyHandlers.ofString())
                    .thenAccept(response -> {
                        if (response.statusCode() == 200) {
                            System.out.println("Data Synced to Web: " + fanSpeed);
                        } else {
                            System.out.println("Server returned: " + response.statusCode());
                        }
                    });

        } catch (Exception e) {
            System.err.println("Dashboard Sync Error: " + e.getMessage());
        }
    }

    public static void main(String[] args) throws InterruptedException {

        SystemState state = new SystemState();

        while (true) {
            // Dashboard positions and speeds are percentages, the simulator works with 0 - 1
            manualSupplyFanOverride = getRedisBoolean("laravel-database-manualSupplyFanOverride", false);
            manualSupplyFanSpeed = getRedisDouble("laravel-database-manualSupplyFanSpeed", 0) / 100;
            manualCoolingValveOverride = getRedisBoolean("laravel-database-manualCoolingValveOverride", false);
            manualCoolingValvePosition = getRedisDouble("laravel-database-manualCoolingValvePosition", 0) / 100;
            manualOutdoorDampersOverride = getRedisBoolean("laravel-database-manualOutdoorDampersOverride", false);
            manualOutdoorDampersPosition = getRedisDouble("laravel-database-manualOutdoorDampersPosition", 0) / 100;

            targetTemperatureF = getRedisDouble("laravel-database-manualTargetTemp", targetTemperatureF);
            if (manualSupplyFanOverride) {
                startFan = getRedisBoolean("laravel-database-manualSupplyFanStatus", false) && manualSupplyFanSpeed > 0;
            }
            // temperatureOutside  = getRedisDouble("outdoorTemp",          temperatureOutside);
            // outdoorHumidity     = getRedisDouble("outdoorHumidity",      outdoorHumidity);
            // relativeHumidity    = getRedisDouble("relativeHumidity",     relativeHumidity);
            // indoorCO2Levels     = getRedisDouble("indoorCO2Levels",      indoorCO2Levels);
            // peopleInRoom        = (int) getRedisDouble("peopleInRoom",   peopleInRoom);
            smokeAlarm          = getRedisBoolean("laravel-database-smokeAlarm",          smokeAlarm);
            fanFailureAlarm     = fanFailureDetected || getRedisBoolean("laravel-database-fanFailureAlarm", false);
            simulateSensorFailure = getRedisBoolean("laravel-database-sensorFailureAlarm", false);
            moldAlarm           = getRedisBoolean("laravel-database-moldAlarm",           false);
            pipeBurst           = getRedisBoolean("laravel-database-pipeBurst",           pipeBurst);
            pipeFrozen          = getRedisBoolean("laravel-database-pipeFrozen",          pipeFrozen);
            beltSnapped         = getRedisBoolean("laravel-database-beltSnapped",         beltSnapped);

            // System remarks during various states
            String systemRemark = smokeAlarm ? "CRITICAL: FIRE ALARM"
                    : fanFailureAlarm ? "CRITICAL: FAN FAILURE"
                            : sensorFailureAlarm ? "FAULT: SENSOR OOB"
                                    : moldAlarm ? "CRITICAL: MOLD ALERT"
                                            : (state.minCycleCounter > 0) ? "TIMER: SHORT-CYCLE LOCKOUT"
                                                    : (fanRunning) ? "NORMAL: COOLING ACTIVE" : "NORMAL: STANDBY";

            System.out.println("\n\n========================================================================");
            System.out.println("\tBUILDING AUTOMATIONS SYSTEM (V 1.0)");
            System.out.println("========================================================================");
            System.out.println("Room Temperature: [ " + String.format("%.2f", roomTemperatureF) + " F ] " + "\t| |\t" + "OUTDOOR TEMPERATURE: " + " [ " + String.format("%.2f", temperatureOutside) + " F ] ");
            System.out.println("Target Temperature: [ " + String.format("%.2f", targetTemperatureF) + " F ] " + "\t| |\t" + "OUTDOOR TEMPERATURE: ECONOMIZER");
            System.out.println("========================================================================");
            System.out.println("Fan Status: [ " + (fanRunning ? "RUNNING" : "STOPPED") + " ] " + "| |" + " Damper Position " + " [ " + String.format("%.2f", outdoorDampersPosition * 100) + "% ] ");
            System.out.println("Fan Speed: [ " + String.format("%.2f", fanSpeed * 100) + "% ] " + "| |" + " Valve Position " + " [ " + String.format("%.2f", valvePosition * 100) + "% ] ");
            System.out.println("========================================================================");
            System.out.println("Humidifier Running: [ " + (humidifierRunning ? "RUNNING" : "STOPPED") + " ] " + "| |" + " Dehumidifier Running: [ " + (dehumidificationMode ? "RUNNING" : "STOPPED") + " ] ");
            System.out.println("========================================================================");
            System.out.println("Humidity Levels: [ " + (outdoorHumidity) + "% ] " + "| |" + " Relative Humidity " + " [ " + String.format("%.2f", relativeHumidity) + "% ] ");
            System.out.println("Indoor CO2 Levels: [ " + String.format("%.2f", indoorCO2Levels) + " ppm ] ");
            System.out.println("========================================================================");
            System.out.println("Active Alarms: [" + (smokeAlarm ? "Smoke Alarm" : "") + (fanFailureAlarm ? "Fan Failure" : "") + (sensorFailureAlarm ? "Sensor Failure" : "") + "]");
            System.out.println("System Health: [" + systemRemark + "]");

            toggleFan(state);

            // Continuously send the data to the web-based dashboard for the Air Handling Unit (AHU)
            sendToDashboard(
                roomTemperatureF,
                fanSpeed,
                fanRunning,
                humidifierRunning,
                dehumidificationMode,
                temperatureOutside,
                outdoorDampersPosition,
                valvePosition,
                relativeHumidity,
                indoorCO2Levels
            );
        }
    }
}