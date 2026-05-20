// ============================================================
// esp32_ldr_divisor_firmware.ino
//
// ESP32 + LDR em divisor resistivo + PHP/MySQL
//
// Ligação elétrica:
//
//   3V3 ─── LDR ───●─── Resistor 10 kΩ ─── GND
//                  │
//                GPIO 34
//
// Função:
//   - Ler a tensão analógica no GPIO 34
//   - Calcular tensão no ponto central do divisor
//   - Estimar a resistência do LDR
//   - Acionar LED no GPIO 5 conforme luminosidade
//   - Enviar dados ao servidor PHP via HTTP POST em JSON
//
// Bibliotecas:
//   - WiFi
//   - HTTPClient
//   - ArduinoJson
// ============================================================

#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

// ------------------------------------------------------------
// Configuração Wi-Fi
// ------------------------------------------------------------

const char* WIFI_SSID     = "Alison";
const char* WIFI_PASSWORD = "12345678";

// URL base da aplicação PHP
const char* SERVER_URL = "http://56.124.102.67/chaves";

// Identificação do dispositivo
const char* DEVICE_ID = "esp32-01";

// ------------------------------------------------------------
// Pinos
// ------------------------------------------------------------

#define PIN_LDR_ADC 34
#define PIN_LED     5

// ------------------------------------------------------------
// Parâmetros do divisor de tensão
// ------------------------------------------------------------

const float VREF = 3.3;              // tensão de alimentação do divisor
const float ADC_MAX = 4095.0;        // ADC de 12 bits do ESP32
const float RESISTOR_FIXO = 10000.0; // resistor de 10 kΩ

// Limite de tensão para considerar ambiente escuro
// Ajuste conforme os testes reais do seu circuito
const float LIMIAR_ESCURO_V = 1.65;

// Intervalo de envio ao servidor
const unsigned long SEND_INTERVAL = 500;

unsigned long lastSend = 0;
int ledState = 0;

// ------------------------------------------------------------
// Função de leitura média do ADC
// ------------------------------------------------------------

int readAdcAverage(int pin, int samples = 20) {
    long sum = 0;

    for (int i = 0; i < samples; i++) {
        sum += analogRead(pin);
        delay(2);
    }

    return sum / samples;
}

// ------------------------------------------------------------
// Setup
// ------------------------------------------------------------

void setup() {
    Serial.begin(115200);

    pinMode(PIN_LED, OUTPUT);
    digitalWrite(PIN_LED, LOW);

    analogReadResolution(12);
    analogSetPinAttenuation(PIN_LDR_ADC, ADC_11db);

    Serial.println("Inicializando ESP32 com LDR em divisor resistivo...");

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

// ------------------------------------------------------------
// Loop principal
// ------------------------------------------------------------

void loop() {
    int adcValue = readAdcAverage(PIN_LDR_ADC);

    float voltage = (adcValue / ADC_MAX) * VREF;

    float ldrResistance = 0.0;

    if (voltage > 0.01) {
        ldrResistance = RESISTOR_FIXO * ((VREF / voltage) - 1.0);
    }

    int luminosityPercent = map(adcValue, 0, 4095, 0, 100);

    int ambienteEscuro = (voltage < LIMIAR_ESCURO_V) ? 1 : 0;

    ledState = ambienteEscuro;
    digitalWrite(PIN_LED, ledState ? HIGH : LOW);

    Serial.println("--------------------------------");
    Serial.print("ADC GPIO 34: ");
    Serial.println(adcValue);

    Serial.print("Tensao no divisor: ");
    Serial.print(voltage, 3);
    Serial.println(" V");

    Serial.print("Resistencia estimada do LDR: ");
    Serial.print(ldrResistance, 1);
    Serial.println(" ohms");

    Serial.print("Luminosidade estimada: ");
    Serial.print(luminosityPercent);
    Serial.println(" %");

    Serial.print("Ambiente: ");
    Serial.println(ambienteEscuro ? "ESCURO" : "CLARO");

    Serial.print("LED GPIO 5: ");
    Serial.println(ledState ? "LIGADO" : "DESLIGADO");

    if (millis() - lastSend >= SEND_INTERVAL) {
        lastSend = millis();

        if (WiFi.status() == WL_CONNECTED) {
            sendDataToServer(
                adcValue,
                voltage,
                ldrResistance,
                luminosityPercent,
                ambienteEscuro
            );
        } else {
            Serial.println("Wi-Fi desconectado. Tentando reconectar...");
            WiFi.disconnect();
            delay(1000);
            WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
        }
    }

    delay(200);
}

// ------------------------------------------------------------
// Envio de dados ao servidor PHP
// ------------------------------------------------------------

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

// Campo principal esperado pelo site
payload["ldr_analog"] = adcValue;

// Campos de compatibilidade
payload["gpio34"] = adcValue;
payload["ldr_adc"] = adcValue;

// Dados digitais
payload["ldr_digital"] = ambienteEscuro;
payload["button"] = ambienteEscuro;
payload["dark"] = ambienteEscuro;

// LED
payload["led"] = ledState;

// Dados auxiliares
payload["ldr_voltage"] = voltage;
payload["ldr_resistance"] = ldrResistance;
payload["luminosity"] = luminosityPercent;

    String body;
    serializeJson(payload, body);

    Serial.print("POST -> ");
    Serial.println(body);

    int httpCode = http.POST(body);

    if (httpCode > 0) {
        Serial.print("HTTP Code: ");
        Serial.println(httpCode);

        String response = http.getString();
        Serial.print("Resposta do servidor: ");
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

                    Serial.print("LED alterado pelo servidor: ");
                    Serial.println(ledState ? "LIGADO" : "DESLIGADO");
                }
            }
        }

    } else {
        Serial.print("Erro HTTP: ");
        Serial.println(httpCode);
    }

    http.end();
}

// ============================================================
// Observações importantes:
//
// 1. GPIO 34 é somente entrada. Ele é adequado para leitura ADC.
//
// 2. O ESP32 deve receber no máximo 3,3 V no GPIO 34.
//
// 3. Se a ligação for invertida:
//
//      3V3 ─── Resistor 10 kΩ ───●─── LDR ─── GND
//                                │
//                              GPIO 34
//
//    então a lógica de claro/escuro será invertida.
//    Nesse caso, altere:
//
//      int ambienteEscuro = (voltage < LIMIAR_ESCURO_V) ? 1 : 0;
//
//    para:
//
//      int ambienteEscuro = (voltage > LIMIAR_ESCURO_V) ? 1 : 0;
//
// 4. O valor LIMIAR_ESCURO_V = 1.65 V é inicial.
//    Recomenda-se ajustar esse valor observando a leitura no Serial Monitor.
// ============================================================