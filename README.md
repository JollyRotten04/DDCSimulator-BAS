<!-- 

Overview: This project was developed by me as a capstone during my studies of the concept of Building Automation Systems (BAS) as a way of solidifying and implementing what I've learned, as well as developing tangible results showcasing proof of understanding of the concepts present and practiced in the industry 

-->

<!-- 

    Project Title: Direct Digital Control (DDC) Simulator: Air Handling Unit (AHU) Sequence of Operations & Variable Air Volume (VAV) Control Engine

    Description: A functional Java-based Direct Digital Control (DDC) simulator for an Air Handling Unit (AHU) simulating and implementing standard industry-based safety interlocking (Smoke, Fan Failure, Temperature Sensor Failure Alarms), proportional Variable Air Volume (VAV) modulation (Chilled Water Valves, Outdoor Ducts), and energy-efficient economizer cycles (If cold outside, make use of cold outdoor temperatures instead of chilled-water to save energy).

    Present Features:

        * Sequence of Operations (SOO): Before the fan is turned on, the system initially checks for the Valve-Fan Handshake, if either the chilled water valve or the outdoor ducts (should the temperature outside be sufficiently cold) are open at a certain amount (50% in this case) to ensure the fan isn't just blowing warm air into the room.

        * Proportional Control (Variable Air Volume or VAV): The chilled water valve and/or outdoor damps are AO (Analog Output), they open according to the cooling demand for the room, and gradually close as the room cools and approaches the ideal temperature

        * Safety Interlocking: Before everything else, the system INITIALLY checks if any alarms (Smoke, Fan Failure, or Temperature Sensor Failure) are triggered and adjusts accordingly. Smoke and Fan Failure alarms HARD OVERRIDE the fan to closed to ensure safety of both people and equipment. Temperature Sensor Failure keeps the fan and valve at full-blast as a safety precaution when temperature reading is out of bounds and is therefore unreliable

        * Hysteresis & Temporal Logic: Made use of a deadband (74-70), temperature is kept within this ideal range by the valves/ducts and fans that adjust dynamically according to the heat/lack of heat of the room. A guard against Short-Cycling was also implemented by making sure the fan stays in its current state for at least three cycles (or as defined by the user) before being allowed to toggle to the next state, ensuring rapid oscillation between states that causes wear and damage to equipment is avoided
    
        * Economizer Logic (Energy-Saver): Added an energy-saving feature. The program first checks if the temperature outside is below a certain threshold (65 degrees Fahrenheit in this case) and then opens the outdoor dampers for cooling instead of the chilled water valves to save energy.

    Technical Stack:

        * Programming Language: Java (OpenJDK 21)
        * Architectural Implementation: State-Machine Logic / Real-Time Simulation Loop
        * User Interface: Command-Line Interface based Real-Time Human Machine Interface (HMI)

    How To Run:

        1. First, clone the github repository
            https://github.com/JollyRotten04/DDCSimulator-BAS.git

        2. Compile the program
            javac DDCSimulator.java

        3. Run the program
            java DDCSimulator

 -->
