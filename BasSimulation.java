
/* Simulation of a Rudimentary Building Automation System Direct Digital Control (DDC) System that implements Priority Checking 
and is capable of Safety Interlock Logic for dynamic control of building edge-devices */


public class BasSimulation {

    // Define initial values
    public static boolean startFan = false; 
    public static double roomTemperatureF = 70;

    // Alarms
    public static boolean smokeAlarm = false;
    public static boolean fanRunning = false;
    public static boolean fanFailureAlarm = false;
    public static boolean sensorFailureAlarm = false;

    // State class to keep track of cycles 
    public static class SystemState {
        public int i = 0;
    }

    public static void toggleFan(BasSimulation.SystemState state) throws InterruptedException{

        // If fan is turned off
        if(!fanRunning){

            if (smokeAlarm) {
                startFan = false; // Keep fan off if smoke alarm is on
                fanRunning = false;
            }

            else if (roomTemperatureF < 40 || roomTemperatureF > 110) {
                sensorFailureAlarm = true; // Trigger sensor failure alarm
                startFan = true; // Override to turn on the fan (better to have on than off in case of sensor failure)
                fanRunning = true;
                System.out.println("Sensor Failure Alarm is ON!" + '\n');
            }

            else{

                if(roomTemperatureF >= 70 && roomTemperatureF <= 74){
                    roomTemperatureF += 3;
                    System.out.println("Fan status: " +  (startFan ? "ON" : "OFF") + '\n');
                }

                else if(roomTemperatureF > 74){

                    if (fanFailureAlarm) {
                        // Do nothing, just catch the condition to exit from the if-else block
                    }

                    else{
                        startFan = true; // Wait for two cycles first before checking
                        fanRunning = true;
                    }


                    // Emulate increasing temperature when fan is off
                    if (fanFailureAlarm) {
                        roomTemperatureF += 1;
                    }

                    else{
                        roomTemperatureF -= 0.5; // Decrease temperature slightly to simulate fluctuation
                    }
                }
            }
        }

        // If fan is turned on
        else {

            if(smokeAlarm) {
                startFan = false;
                fanRunning = false;
                System.out.println("Smoke alarm is ON. Fan turned OFF." + '\n');
                System.out.println("Fan status: " +  (startFan ? "ON" : "OFF") + '\n');
            }

            else{
                
                if(roomTemperatureF >= 70 && roomTemperatureF <= 74){
                    roomTemperatureF -= 0.5;
                    System.out.println("Fan status: " +  (startFan ? "ON" : "OFF") + '\n');
                }

                // To check if fan has failed after being ON for two cycles
                else if (roomTemperatureF > 74 && !sensorFailureAlarm){

                    // Wait two cycles before checking for fan failure
                    if (!(state.i == 2)) {
                        state.i++;

                        // System.out.println("I: " + state.i);
                        System.out.println("Fan status: " +  (startFan ? "ON" : "OFF") + '\n');
                    }

                    else{

                        // fanRunning = false;

                        // Check for fan failure
                        if(startFan && !fanRunning){ 
                            fanFailureAlarm = true; // Trigger the fan failure alarm
                            startFan = false; // Override to turn off the fan in case of error
                            System.out.println("Fan Failure Alarm is ON!" + '\n');
                        }

                        else{
                            state.i = 0; // Reset cycle counter
                        }
                    }

                    roomTemperatureF -= 0.5; // Decrease temperature slightly to simulate fluctuation
                }

                else{
                    
                    if(roomTemperatureF < 70 && !sensorFailureAlarm){
                        startFan = false;
                        fanRunning = false;
                        roomTemperatureF += 0.5;
                        System.out.println("Fan status: " +  (startFan ? "ON" : "OFF") + '\n');
                    }

                    else{
                        System.out.println("Sensor Failure Detected. Fan switched to ON as fallback! \n");
                    }
                }
            }
        }

        Thread.sleep(4000);
    }

    public static void main(String [] args) throws InterruptedException{

        SystemState state = new SystemState();

        while(true){

            System.out.println("Room Temperature: " + roomTemperatureF + " Fahrenheit");

            toggleFan(state);
        }
    }
}