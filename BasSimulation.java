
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
    public static double roomTemperatureF = 70;

    // Alarms
    public static boolean smokeAlarm = false;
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
        // Smoke Alarm
        if (smokeAlarm) {
            startFan = false; // Keep fan off if smoke alarm is on
            fanRunning = false;
        }

        // Sensor Failure Alarm
        else if (roomTemperatureF < 40 || roomTemperatureF > 110) {
            sensorFailureAlarm = true; // Trigger sensor failure alarm
            startFan = true; // Override to turn on the fan (better to have on than off in case of sensor failure)
            fanRunning = true;
            System.out.println("Sensor Failure Alarm is ON!" + '\n');
        }

        // Fan Failure Alarm
        else if(fanFailureAlarm){
            startFan = false; // Shut down fan to protect the system from damage
            fanRunning = false;
        }

        // Normal Operation
        else{

            // Temperature Increment and Decrement Logic to Simulate Temperature Fluctuation
            if(roomTemperatureF < 70 && fanRunning){
                startFan = false;
                fanRunning = false;
            }

            else if(roomTemperatureF > 74 && !fanRunning){
                startFan = true;
                fanRunning = true;
                roomTemperatureF -= 0.5;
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
        }

        Thread.sleep(500);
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