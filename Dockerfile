# Stage 1: build the Java simulator
FROM maven:3.9-eclipse-temurin-17 AS java
WORKDIR /app
COPY pom.xml .
RUN mvn -q dependency:go-offline
COPY src ./src
RUN mvn -q package -DskipTests && rm -f target/original-*.jar

# Stage 2: build Tailwind/Vite assets
FROM node:20 AS assets
WORKDIR /app
COPY gui/package*.json ./
RUN npm ci
COPY gui/ .
RUN npm run build

# Stage 3: runtime with PHP, Redis and Java
FROM php:8.3-cli
RUN apt-get update && apt-get install -y git unzip libzip-dev redis-server \
    && docker-php-ext-install zip \
    && pecl install redis && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=eclipse-temurin:17-jre /opt/java/openjdk /opt/java/openjdk
ENV PATH="/opt/java/openjdk/bin:${PATH}"

WORKDIR /app
COPY gui/ .
COPY --from=assets /app/public/build ./public/build
RUN composer install --no-dev --optimize-autoloader --no-interaction
COPY --from=java /app/target/*.jar /opt/simulator/simulator.jar

CMD redis-server --daemonize yes --save "" --appendonly no \
 && php artisan config:cache \
 && php artisan route:cache \
 && (sleep 10 && DASHBOARD_URL=http://127.0.0.1:${PORT:-10000}/api/ahu/update \
     java -Xmx128m -jar /opt/simulator/simulator.jar > /dev/null 2>&1 &) \
 && PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=0.0.0.0 --port=${PORT:-10000}