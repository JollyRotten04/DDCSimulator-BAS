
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

public class BasSimulation {

    // Initial values
    public static boolean startFan = false; 
    public static double roomTemperatureF = 100;
    public static double targetTemperatureF = 72; // Target temperature for Variable Air Volume (VAV) control
    public static double fanSpeed = 0; // Fan speed percentage (0.2 (20%) - 1 (100%)) for Variable Air Volume (VAV) control
    public static boolean fanRunning = false; // Flagger to check if fan is actually running
    public static double valvePosition = 0; // Valve position percentage (0.2 (20%) - 1.0 (100%))
    public static boolean firstCycle = true; // To keep track if firstCycle has passed 
    public static double temperatureOutside = 64; // Keeps track of temperature outside for decision to use instead of chilled water to save energy
    public static double outdoorDampersPosition = 0; // Dampers for outdoor cool air to come in if it's cold outside (0 (0%) - 1 (100%))

    // Alarm Flags
    public static boolean smokeAlarm = false;
    public static boolean fanFailureAlarm = false;
    public static boolean sensorFailureAlarm = false;

    // Constants
    public static int minOffOnCycles = 3; // Minimum number of cycles to wait before turning the fan on or off to prevent short-cycling
    public static double fullSpeedTemp = 80; // Temperature at which fan should run at full speed for VAV control
    public static double shutOffTemp = 74; // Temperature at which fan should shut off for VAV control

    // State class to keep track of cycles 
    public static class SystemState {
        public int i = 0; // Cycle counter for fan failure detection
        public int minCycleCounter = 0; // Counter to track minimum off/on cycles
    }

    public static void toggleFan(BasSimulation.SystemState state) throws InterruptedException{

        // Make the necessary computations for cooling demand first
        double coolingNeeded = (roomTemperatureF - targetTemperatureF) / (fullSpeedTemp - targetTemperatureF);
        coolingNeeded = Math.max(0.0, Math.min(1.0, coolingNeeded));

        // Valve Position Control Logic for Dynamic Adjustment based on cooling needed
        if(coolingNeeded > 0 && !smokeAlarm && !fanFailureAlarm){

            // If cold outside, open the outdoor dampers to cool the room without much energy, else open the chilled water valve instead to cool the room as needed
            if(temperatureOutside < 65){
                outdoorDampersPosition = coolingNeeded; // Open the outdoor dampers depending on the amount of cooling needed
            }

            else{
                valvePosition = coolingNeeded; // Initially open the chilled water valve according to demand
            }
        }

        else{
            outdoorDampersPosition = 0;
            valvePosition = 0;
        }

        // Check the alarms first (highest priority)
        // Smoke Alarm and/or Fan Failure Alarm
        if (smokeAlarm || fanFailureAlarm) {
            startFan = false; // Keep fan off if smoke alarm is on
            fanRunning = false;
            state.minCycleCounter = 0; // Emergency override

            // For logging of the issue
            if(smokeAlarm){
                // System.out.println("Smoke Alarm is ON!" + '\n');
            }
        }

        // Sensor Failure Alarm
        else if (roomTemperatureF < 40 || roomTemperatureF > 110) {
            sensorFailureAlarm = true; // Trigger sensor failure alarm
            startFan = true; // Override to turn on the fan (better to have on than off in case of sensor failure)
            fanRunning = true;
            fanSpeed = 1; // Set fan to full speed for safety
            // System.out.println("Sensor Failure Alarm is ON!" + '\n');
        }

        // Temporal Logic: Lock cycle logic to prevent short-cycling, counts down from the defined value of minOffOnCycles until it hits zero, then it proceeds to normal operation
        else if(state.minCycleCounter > 0 && !firstCycle){
            state.minCycleCounter--;
            // System.out.println("Timer Active: Lockout for " + state.minCycleCounter + " more cycles.");
        }

        // Normal Operation
        else{

            // Temperature Increment and Decrement Logic to Simulate Temperature Fluctuation
            if(roomTemperatureF < targetTemperatureF && fanRunning){
                startFan = false;
                state.minCycleCounter = minOffOnCycles; // Reset the cycle counter when fan state change for count down, locks the fan from turning back on too quickly
            }

            else if((roomTemperatureF > shutOffTemp && !fanRunning) && (valvePosition >= 0.5 || outdoorDampersPosition >= 0.5 )){
                startFan = true;    
                firstCycle = false;
                state.minCycleCounter = minOffOnCycles; // Reset the cycle counter when fan state change for count down, locks the fan from turning back off too quickly
            }
        }

        // Variable Air Volume (VAV) Control Logic for Dynamic Fan Speed Adjustment (Outside the start and stop fan check logic so it always recomputes as the value of the temperature changes) 
        if(startFan){
            fanSpeed = Math.max(0.2, Math.min(1.0, ((roomTemperatureF - targetTemperatureF) / (fullSpeedTemp - targetTemperatureF)))); // Assigns a minimum fan speed of 20% and maximum of 100% based on temperature difference
        }
        else{
            fanSpeed = 0;
        }

        // For simulation purposes, we can change beltSnapped to true to simulate a mechanical failure
        boolean beltSnapped = false; 
        if (startFan && !beltSnapped) {
            fanRunning = true; 
        } else {
            fanRunning = false;
        }

        // Hardware Validation for Fan, checks to see if the fan is supposed to be starting but isn't running, if this condition persists for two cycles, it triggers the Fan Failure Alarm
        if (startFan && !fanRunning) {
            state.i++; // Increment the "Failure to Start" timer
            if (state.i >= 2) {
                fanFailureAlarm = true;
                // System.out.println("Fan Failure Alarm is ON!" + '\n');
            }
        } else {
            state.i = 0; // Reset if the fan is successfully running or turned off
        }

        // Determine which source is open
        double coolingSource;

        if(valvePosition > 0){
            coolingSource = valvePosition;
        }

        else{
            coolingSource = outdoorDampersPosition;
        }

        // Check if fan is running or not and increment/decrement temperature accordingly
        if(fanRunning){
            roomTemperatureF -= (coolingSource > 0.0 ? (coolingSource * fanSpeed * 2.0) : 0); // Cooling effect proportional to fan speed (VAV control)
            // System.out.println("Fan status: " +  (startFan ? "ON" : "OFF") + '\n');
        }

        else{
            roomTemperatureF += 1;
            // System.out.println("Fan status: " +  (startFan ? "ON" : "OFF") + '\n');
        }

        // Delay of 1 second to avoid rapid logging
        Thread.sleep(1000);
    }

    public static void main(String [] args) throws InterruptedException{

        SystemState state = new SystemState();

        while(true){

            // System.out.println("Room Temperature: " + roomTemperatureF + " Fahrenheit");
            // System.out.println("Valve Position: " + (valvePosition * 100) + " %");
            // System.out.println("Outdoor Dampers Position: " + (outdoorDampersPosition * 100) + " %");
            // System.out.println("Fan Speed: " + (fanSpeed * 100) + " %");

            // For System Remarks
            String systemRemark = smokeAlarm ? "CRITICAL: FIRE ALARM" :
                fanFailureAlarm ? "CRITICAL: FAN FAILURE" :
                sensorFailureAlarm ? "FAULT: SENSOR OOB" :
                (state.minCycleCounter > 0) ? "TIMER: SHORT-CYCLE LOCKOUT" :
                (fanRunning) ? "NORMAL: COOLING ACTIVE" : "NORMAL: STANDBY";

            System.out.println("\n\n========================================================================");
            System.out.println("\tBUILDING AUTOMATIONS SYSTEM (V 1.0)");
            System.out.println("========================================================================");
            System.out.println("Room Temperature: [ " + roomTemperatureF + " F ] " + "\t| |\t" + "OUTDOOR TEMPERATURE: " + " [ " + temperatureOutside + " ] ");
            System.out.println("Target Temperature: [ " + targetTemperatureF + " F ] " + "\t| |\t" + "OUTDOOR TEMPERATURE: ECONOMIZER");
            System.out.println("========================================================================");
            System.out.println("Fan Status: [ " + (fanRunning ? "RUNNING" : "STOPPED") + " ] " + "| |" + "Damper Position " + " [ " + outdoorDampersPosition + "% ] ");
            System.out.println("Fan Speed: [ " + fanSpeed + " ] " + "| |" + "Valve Position " + " [ " + valvePosition + "% ] ");
            System.out.println("========================================================================");
            System.out.println("Active Alarms: [" + (smokeAlarm ? "Smoke Alarm" : "") + (fanFailureAlarm ? "Fan Failure" : "") + (sensorFailureAlarm ? "Sensor Failure" : "") + "]");
            System.out.println("System Health: [" + systemRemark + "]");


            toggleFan(state);
        }
    }
}