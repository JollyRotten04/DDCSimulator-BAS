
/* Simulation of a Rudimentary Building Automation System Direct Digital Control (DDC) System that implements Priority Checking 
and is capable of Safety Interlock Logic for dynamic control of building edge-devices */

// Test Cases:
// 1. Normal Operation: Room temperature starts at 70°F, fan should turn on when temperature exceeds 74°F and turn off when it drops below 70°F.
// 2. Smoke Alarm Activation: When the smoke alarm is activated, the fan should turn off immediately regardless of the room temperature.
// 3. Sensor Failure: If the room temperature sensor fails (e.g., reports an out-of-bounds value), the system should trigger a sensor failure alarm and turn on the fan as a safety measure.
// 4. Fan Failure: If the fan fails to turn on while startFan variable is active for two consecutive cycles, the system should trigger a fan failure alarm and turn off the fan.   


public class BasSimulation {

    // Define initial values
    public static boolean startFan = false; 
    public static double roomTemperatureF = 10;

    // Alarms
    public static boolean smokeAlarm = true;
    public static boolean fanRunning = false;
    public static boolean fanFailureAlarm = false;
    public static boolean sensorFailureAlarm = false;

    // Constants
    public static int minOffOnCycles = 3; // Minimum number of cycles to wait before turning the fan on or off to prevent short-cycling

    // State class to keep track of cycles 
    public static class SystemState {
        public int i = 0; // Cycle counter for fan failure detection
        public int minCycleCounter = 0; // Counter to track minimum off/on cycles
    }

    public static void toggleFan(BasSimulation.SystemState state) throws InterruptedException{

        // Check the alarms first (highest priority)
        // Smoke Alarm and/or Fan Failure Alarm
        if (smokeAlarm || fanFailureAlarm) {
            startFan = false; // Keep fan off if smoke alarm is on
            fanRunning = false;
            state.minCycleCounter = 0; // Emergency override

            // For logging of the issue
            if(smokeAlarm){
                System.out.println("Smoke Alarm is ON!" + '\n');
            }
        }

        // Sensor Failure Alarm
        else if (roomTemperatureF < 40 || roomTemperatureF > 110) {
            sensorFailureAlarm = true; // Trigger sensor failure alarm
            startFan = true; // Override to turn on the fan (better to have on than off in case of sensor failure)
            fanRunning = true;
            System.out.println("Sensor Failure Alarm is ON!" + '\n');
        }

        // Lock cycle logic to prevent short-cycling, counts down from the defined value of minOffOnCycles until it hits zero, then it proceeds to normal operation
        else if(state.minCycleCounter > 0){
            state.minCycleCounter--;
            System.out.println("Timer Active: Lockout for " + state.minCycleCounter + " more cycles.");
        }

        // Normal Operation
        else{

            // Temperature Increment and Decrement Logic to Simulate Temperature Fluctuation
            if(roomTemperatureF < 70 && fanRunning){
                startFan = false;
                state.minCycleCounter = minOffOnCycles; // Reset the cycle counter when fan state change for count down, locks the fan from turning back on too quickly
            }

            else if((roomTemperatureF > 74 && !fanRunning)){
                startFan = true;
                state.minCycleCounter = minOffOnCycles; // Reset the cycle counter when fan state change for count down, locks the fan from turning back off too quickly
            }
        }

        // For simulation purposes, we can change beltSnapped to true to simulate a mechanical failure
        boolean beltSnapped = false; 
        if (startFan && !beltSnapped) {
            fanRunning = true; 
        } else {
            fanRunning = false;
        }

        if (startFan && !fanRunning) {
            state.i++; // Increment the "Failure to Start" timer
            if (state.i >= 2) {
                fanFailureAlarm = true;
                System.out.println("Fan Failure Alarm is ON!" + '\n');
            }
        } else {
            state.i = 0; // Reset if the fan is successfully running or turned off
        }

        // Check if fan is running or not and increment/decrement temperature accordingly
        if(fanRunning){
            roomTemperatureF -= 0.5;
            System.out.println("Fan status: " +  (startFan ? "ON" : "OFF") + '\n');
        }

        else{
            roomTemperatureF += 1;
            System.out.println("Fan status: " +  (startFan ? "ON" : "OFF") + '\n');
        }

        // Delay of 1 second to avoid rapid logging
        Thread.sleep(1000);
    }

    public static void main(String [] args) throws InterruptedException{

        SystemState state = new SystemState();

        while(true){

            System.out.println("Room Temperature: " + roomTemperatureF + " Fahrenheit");
            // System.out.println("Minimum Off/On Cycle Counter: " + state.minCycleCounter);

            toggleFan(state);
        }
    }
}