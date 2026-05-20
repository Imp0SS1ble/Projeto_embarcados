// ============================================================
// esp32_ldr_gpio34_corrigido.ino
// ESP32 + LDR em série com resistor de 10 kΩ + PHP/MySQL
//
// Ligação considerada:
//   3V3 ---- LDR ---- GPIO 34 ---- Resistor 10 kΩ ---- GND
//
// A tensão lida no GPIO 34 aumenta com maior luminosidade.
// ============================================================

#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

const char* WIFI_SSID     = "Wokwi-GUEST";
const char* WIFI_PASSWORD = "";

const char* SERVER_URL = "http://56.124.102.67/chaves";
const char* DEVICE_ID  = "esp32-01";

#define PIN_LDR_ADC 34
#define PIN_LED     5

const float VREF = 3.3;
const float ADC_MAX = 4095.0;
const float RESISTOR_FIXO = 10000.0;

// Ajuste conforme sua montagem.
// Com LDR no 3V3 e resistor no GND, tensão baixa indica ambiente escuro.
const float LIMIAR_ESCURO_V = 1.65;

const unsigned long SEND_INTERVAL = 1000;
unsigned long lastSend = 0;
int ledState = 0;

int readAdcAverage(int pin, int samples = 20) {
    long sum = 0;
    for (int i = 0; i < samples; i++) {
        sum += analogRead(pin);
        delay(2);
    }
    return sum / samples;
}

void setup() {
    Serial.begin(115200);

    pinMode(PIN_LED, OUTPUT);
    digitalWrite(PIN_LED, LOW);

    analogReadResolution(12);
    analogSetPinAttenuation(PIN_LDR_ADC, ADC_11db);

    Serial.println("Inicializando leitura LDR no GPIO 34...");

    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    Serial.print("Conectando ao Wi-Fi");

    int attempts = 0;
    while (WiFi.status() != WL_CONNECTED && attempts < 20) {
        delay(500);
        Serial.print(".");
        attempts++;
    }

    if (WiFi.status() == WL_CONNECTED) {
        Serial.println("\nWi-Fi conectado.");
        Serial.print("IP local: ");
        Serial.println(WiFi.localIP());
    } else {
        Serial.println("\nFalha ao conectar no Wi-Fi.");
    }
}

void loop() {
    int adcValue = readAdcAverage(PIN_LDR_ADC);
    float voltage = (adcValue / ADC_MAX) * VREF;

    float ldrResistance = 0.0;
    if (voltage > 0.01) {
        ldrResistance = RESISTOR_FIXO * ((VREF / voltage) - 1.0);
    }

    int luminosityPercent = map(adcValue, 0, 4095, 0, 100);
    luminosityPercent = constrain(luminosityPercent, 0, 100);

    int ambienteEscuro = (voltage < LIMIAR_ESCURO_V) ? 1 : 0;

    ledState = ambienteEscuro;
    digitalWrite(PIN_LED, ledState ? HIGH : LOW);

    Serial.println("--------------------------------");
    Serial.print("GPIO 34 ADC: ");
    Serial.println(adcValue);
    Serial.print("Tensao GPIO 34: ");
    Serial.print(voltage, 3);
    Serial.println(" V");
    Serial.print("Resistencia estimada LDR: ");
    Serial.print(ldrResistance, 1);
    Serial.println(" ohms");
    Serial.print("Luminosidade estimada: ");
    Serial.print(luminosityPercent);
    Serial.println(" %");
    Serial.print("Ambiente: ");
    Serial.println(ambienteEscuro ? "ESCURO" : "CLARO");

    if (millis() - lastSend >= SEND_INTERVAL) {
        lastSend = millis();

        if (WiFi.status() == WL_CONNECTED) {
            sendDataToServer(adcValue, voltage, ldrResistance, luminosityPercent, ambienteEscuro);
        } else {
            Serial.println("Wi-Fi desconectado. Tentando reconectar...");
            WiFi.disconnect();
            delay(1000);
            WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
        }
    }

    delay(200);
}

void sendDataToServer(
    int adcValue,
    float voltage,
    float ldrResistance,
    int luminosityPercent,
    int ambienteEscuro
) {
    HTTPClient http;
    String url = String(SERVER_URL) + "/api/device.php";

    http.begin(url);
    http.addHeader("Content-Type", "application/json");

    StaticJsonDocument<512> payload;

    payload["device_id"] = DEVICE_ID;

    // Campos usados pelo banco e pelo dashboard atual.
    payload["ldr_digital"] = ambienteEscuro;
    payload["ldr_analog"]  = adcValue;
    payload["button"]      = ambienteEscuro;
    payload["led"]         = ledState;

    // Campos adicionais para compatibilidade e diagnóstico.
    payload["ldr_adc"]        = adcValue;
    payload["gpio34"]         = adcValue;
    payload["ldr_voltage"]    = voltage;
    payload["ldr_resistance"] = ldrResistance;
    payload["luminosity"]     = luminosityPercent;
    payload["dark"]           = ambienteEscuro;

    String body;
    serializeJson(payload, body);

    Serial.print("POST -> ");
    Serial.println(body);

    int httpCode = http.POST(body);

    if (httpCode > 0) {
        Serial.print("HTTP Code: ");
        Serial.println(httpCode);

        String response = http.getString();
        Serial.print("Resposta: ");
        Serial.println(response);

        StaticJsonDocument<512> responseJson;
        DeserializationError error = deserializeJson(responseJson, response);

        if (!error && responseJson.containsKey("commands")) {
            JsonArray commands = responseJson["commands"].as<JsonArray>();

            for (JsonObject cmd : commands) {
                const char* command = cmd["command"];
                int value = cmd["value"];

                if (strcmp(command, "led") == 0) {
                    ledState = value;
                    digitalWrite(PIN_LED, ledState ? HIGH : LOW);
                }
            }
        }
    } else {
        Serial.print("Erro HTTP: ");
        Serial.println(httpCode);
    }

    http.end();
}
