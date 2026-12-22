# Direct Digital Control (DDC) Simulator
### Air Handling Unit (AHU) Sequence of Operations & Variable Air Volume (VAV) Control Engine

## Overview

The Direct Digital Control (DDC) Simulator is a Java-based Building Automation System (BAS) simulation project developed as the culmination of my passion for Buildings Automation Systems (BAS). It was designed to explore, implement, and demonstrate fundamental concepts used in commercial building automation and HVAC control systems.

The project translates theoretical knowledge of HVAC automation, control sequences, safety interlocking, and energy management into a functional software simulation. It serves as a practical demonstration of how a Direct Digital Controller (DDC) manages an Air Handling Unit (AHU) through real-time monitoring, automated decision-making, and dynamic control logic.

## Project Description

The simulator implements an industry-inspired Air Handling Unit (AHU) control sequence, incorporating equipment safety mechanisms, proportional cooling control, and energy-efficient economizer operation.

It simulates the interaction between critical HVAC components, including the supply fan, chilled water valve, and outdoor air dampers, while responding dynamically to room temperature conditions, system alarms, and predefined operating parameters.

## Key Features & Implementations

### 1. Sequence of Operations (SOO) & Startup Interlocking

Implements a startup sequence that verifies the availability of sufficient cooling before activating the supply fan.

- Introduces a **Valve-Fan Handshake** mechanism that checks whether the chilled water valve or outdoor air dampers have reached a minimum opening threshold (50% by default).
- Prevents the fan from operating without an established cooling path.
- Ensures that the required cooling components are appropriately positioned before fan activation.

### 2. Proportional Control (VAV Modulation)

Implements dynamic cooling control through proportional modulation of the system's analog outputs.

- Simulates Analog Output (AO) control of the chilled water valve and outdoor air dampers.
- Adjusts actuator positions according to the room's cooling demand.
- Gradually reduces valve or damper openings as the room temperature approaches its target range.
- Provides responsive temperature regulation rather than relying solely on binary ON/OFF control.

### 3. Safety Interlocking & Alarm Management

Implements priority-based safety logic to monitor critical system conditions and override normal operating sequences when necessary.

- **Smoke Alarm:** Overrides normal operation and shuts down the supply fan.
- **Fan Failure Alarm:** Overrides normal operation and commands the fan to the OFF state.
- **Temperature Sensor Failure:** Detects invalid or out-of-range temperature readings and activates a predefined fallback operating mode.

Safety alarms take priority over normal control operations, ensuring that critical system conditions are handled before ordinary temperature regulation.

*Note: The temperature sensor failure fallback is a simulated control strategy and should not be interpreted as a universally recommended HVAC safety response. Actual fail-safe behavior requires application-specific engineering and equipment protection requirements.*

### 4. Hysteresis & Temporal Logic

Implements temperature deadband control and anti-short-cycling mechanisms to improve operational stability.

- Uses a configurable temperature deadband of **70°F–74°F** to maintain room temperature within the desired operating range.
- Prevents unnecessary actuator adjustments when temperature remains within the acceptable range.
- Implements a minimum-state-duration mechanism that requires the fan to remain in its current state for at least three simulation cycles (configurable) before permitting another state transition.
- Reduces rapid ON/OFF oscillations that can contribute to unnecessary equipment wear.

### 5. Economizer Logic (Energy Optimization)

Implements an outdoor air economizer strategy to reduce reliance on mechanical cooling when favorable outdoor conditions are available.

- Monitors outdoor temperature against a configurable economizer threshold of **65°F**.
- Prioritizes outdoor air cooling through damper modulation when outdoor conditions are suitable.
- Reduces or avoids chilled water valve operation when economizer cooling can satisfy the cooling demand.
- Simulates an energy-conscious cooling strategy commonly found in modern HVAC automation systems.

## Technical Stack

| Component | Technology / Implementation |
|---|---|
| Programming Language | Java |
| Runtime / Development Environment | OpenJDK 21 (builds for Java 17 or later) |
| Control Architecture | State-Machine Logic |
| Simulation Engine | Real-Time Simulation Loop |
| Control Methodology | Proportional Control, Hysteresis & Temporal Logic |
| User Interface | Command-Line Interface (CLI) and optional web dashboard (Laravel, Livewire) |
| Simulator-Dashboard Link | Redis (settings) and HTTP (live readings) |
| Interface Concept | Text-Based Human-Machine Interface (HMI) |

## How to Run

The project has two parts: the Java simulator, which contains the control logic and the CLI display, and an optional Laravel web dashboard in `gui/`. They exchange settings through Redis.

### Prerequisites

- Java Development Kit (JDK) 17 or later, and Maven
- Redis running on `localhost:6379` (the simulator does not start without it)
- For the web dashboard: PHP 8.2 or later with the `redis` extension, Composer, and Node.js 20.19 or later

### 1. Clone the Repository

```bash
git clone https://github.com/JollyRotten04/DDCSimulator-BAS.git
cd DDCSimulator-BAS
```

### 2. Build the Simulator

```bash
mvn package
```

### 3. Run the Simulator (CLI only)

```bash
java -jar target/simulator-1.0.jar
```

Press `Ctrl+C` to stop it.

### 4. Run with the Web Dashboard

Set up the dashboard once:

```bash
cd gui
composer install
npm ci
npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --force
```

Start the dashboard from the `gui` folder:

```bash
php artisan serve
```

Then start the simulator from the project root in a second terminal, pointing it at the dashboard.

macOS / Linux:

```bash
DASHBOARD_URL=http://127.0.0.1:8000/api/ahu/update java -jar target/simulator-1.0.jar
```

Windows PowerShell:

```powershell
$env:DASHBOARD_URL = "http://127.0.0.1:8000/api/ahu/update"
java -jar target/simulator-1.0.jar
```

Open `http://127.0.0.1:8000` in a browser. Keep `APP_NAME=Laravel` in `gui/.env`: it sets the prefix of the Redis keys the simulator reads.

## Project Objectives

This project was developed to demonstrate the practical application of Building Automation System concepts through software engineering. Its primary objectives include:

- Translating HVAC Sequence of Operations into executable control logic.
- Understanding the relationship between sensors, actuators, and automated equipment.
- Implementing safety interlocks and alarm-priority handling.
- Exploring proportional control and temperature regulation.
- Demonstrating energy optimization through economizer operation.
- Applying state-machine architecture and temporal constraints to real-time simulation.

## Project Context

**Project Type:** Academic Capstone / Personal Portfolio Project  
**Domain:** Building Automation Systems (BAS) / HVAC Controls  
**System:** Air Handling Unit (AHU)  
**Control Strategy:** Direct Digital Control (DDC)  
**Language:** Java (OpenJDK 21)

---

*This project is an educational simulation of selected HVAC control concepts. It is not intended to directly control physical HVAC equipment or replace a certified Building Automation System controller.*
