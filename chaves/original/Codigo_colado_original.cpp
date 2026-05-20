// ============================================================
// esp32_ldr_firmware.ino — Firmware ESP32 com LDR + PHP + MySQL
//
// Função:
//   - Ler o LDR pela saída digital D0
//   - Ler o LDR pela saída analógica A0
//   - Acender LED no GPIO 5 quando detectar baixa luminosidade
//   - Enviar os dados para aplicação PHP via HTTP POST
//
// Bibliotecas necessárias:
//   - WiFi
//   - HTTPClient
//   - ArduinoJson
// ============================================================

#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

// ── Configuração Wi-Fi ───────────────────────────────────────

const char* WIFI_SSID     = "Wokwi-GUEST";
const char* WIFI_PASSWORD = "";

// URL base da aplicação PHP
const char* SERVER_URL    = "http://56.124.102.67/chaves";

// ID único do dispositivo
const char* DEVICE_ID     = "esp32-01";

// ── Definição de pinos ───────────────────────────────────────
//
// LDR com módulo:
//   D0 → saída digital do módulo LDR
//   A0 → saída analógica do módulo LDR
//
// Observação:
//   Para leitura analógica no ESP32 com Wi-Fi, prefira pinos ADC1.
//   Exemplos ADC1: GPIO 32, 33, 34, 35, 36, 39.

#define PIN_LDR_D0   14      // Saída digital D0 do módulo LDR
#define PIN_LDR_A0   34      // Saída analógica A0 do módulo LDR
#define PIN_LED      5       // LED externo na saída GPIO 5

// ── Configuração lógica do LDR ───────────────────────────────
//
// Muitos módulos LDR com comparador LM393 enviam LOW no D0 quando está escuro.
// Se no seu módulo ocorrer o contrário, troque LOW por HIGH.

#define LDR_ESCURO_D0 LOW

// ── Estado interno ───────────────────────────────────────────

int lastLdrDigitalState = HIGH;
int ledState = 0;

bool wifiConnected = false;

unsigned long lastPoll = 0;
const long POLL_INTERVAL = 1000;   // intervalo de envio em ms

// ── Setup ────────────────────────────────────────────────────

void setup() {
    Serial.begin(115200);

    pinMode(PIN_LDR_D0, INPUT);
    pinMode(PIN_LED, OUTPUT);

    digitalWrite(PIN_LED, LOW);

    // Configura resolução do ADC do ESP32
    analogReadResolution(12);      // leitura de 0 a 4095

    // Conecta ao Wi-Fi
    Serial.print("Conectando ao Wi-Fi");
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

    int attempts = 0;

    while (WiFi.status() != WL_CONNECTED && attempts < 20) {
        delay(500);
        Serial.print(".");
        attempts++;
    }

    if (WiFi.status() == WL_CONNECTED) {
        wifiConnected = true;

        Serial.println("\nWi-Fi conectado!");
        Serial.print("IP local: ");
        Serial.println(WiFi.localIP());

        // Pisca o LED 3 vezes para confirmar conexão
        for (int i = 0; i < 3; i++) {
            digitalWrite(PIN_LED, HIGH);
            delay(150);
            digitalWrite(PIN_LED, LOW);
            delay(150);
        }
    } else {
        Serial.println("\nFalha no Wi-Fi — operando offline");
    }
}

// ── Loop principal ───────────────────────────────────────────

void loop() {
    // Leitura digital do LDR
    int ldrDigitalState = digitalRead(PIN_LDR_D0);

    // Converte leitura digital para variável lógica
    // 1 = escuro
    // 0 = claro
    int ldrEscuro = (ldrDigitalState == LDR_ESCURO_D0) ? 1 : 0;

    // Leitura analógica do LDR
    int ldrAnalogValue = analogRead(PIN_LDR_A0);

    // Acionamento local do LED
    // LED liga quando o LDR detectar baixa luminosidade
    ledState = ldrEscuro;
    digitalWrite(PIN_LED, ledState ? HIGH : LOW);

    // Exibe no Serial apenas quando o estado digital mudar
    if (ldrDigitalState != lastLdrDigitalState) {
        Serial.print("LDR digital: ");
        Serial.println(ldrEscuro ? "ESCURO" : "CLARO");

        Serial.print("LDR analogico: ");
        Serial.println(ldrAnalogValue);

        Serial.print("LED GPIO 5: ");
        Serial.println(ledState ? "LIGADO" : "DESLIGADO");

        lastLdrDigitalState = ldrDigitalState;
    }

    // Envio periódico ao servidor
    if (millis() - lastPoll >= POLL_INTERVAL) {
        lastPoll = millis();

        if (WiFi.status() == WL_CONNECTED) {
            reportAndReceive(ldrEscuro, ldrAnalogValue);
        } else {
            Serial.println("Wi-Fi desconectado. Tentando reconectar...");

            WiFi.disconnect();
            delay(1000);
            WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
            delay(5000);
        }
    }
}

// ── Comunicação com servidor PHP ─────────────────────────────
//
// Envia:
//   - device_id
//   - ldr_digital
//   - ldr_analog
//   - led
//
// Também envia "button" por compatibilidade com o código anterior.
// Neste caso:
//   button = 1 quando está escuro
//   button = 0 quando está claro

void reportAndReceive(int ldrDigitalValue, int ldrAnalogValue) {
    HTTPClient http;

    String url = String(SERVER_URL) + "/api/device.php";

    http.begin(url);
    http.addHeader("Content-Type", "application/json");

    StaticJsonDocument<256> payload;

    payload["device_id"]   = DEVICE_ID;
    payload["ldr_digital"] = ldrDigitalValue;
    payload["ldr_analog"]  = ldrAnalogValue;
    payload["led"]         = ledState;

    // Compatibilidade com o exemplo anterior do botão
    payload["button"]      = ldrDigitalValue;

    String body;
    serializeJson(payload, body);

    Serial.print("POST → ");
    Serial.println(body);

    int httpCode = http.POST(body);

    if (httpCode == 200) {
        String response = http.getString();

        Serial.print("Resposta: ");
        Serial.println(response);

        StaticJsonDocument<512> doc;
        DeserializationError err = deserializeJson(doc, response);

        if (!err && doc.containsKey("commands")) {
            JsonArray commands = doc["commands"].as<JsonArray>();

            for (JsonObject cmd : commands) {
                const char* command = cmd["command"];
                int value = cmd["value"];

                Serial.print("Comando recebido: ");
                Serial.print(command);
                Serial.print(" = ");
                Serial.println(value);

                // Caso o servidor envie comando manual para LED
                if (strcmp(command, "led") == 0) {
                    ledState = value;
                    digitalWrite(PIN_LED, ledState ? HIGH : LOW);

                    Serial.print("LED comandado pelo servidor: ");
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
// ESQUEMA DE LIGAÇÃO
// ─────────────────
//
// Módulo LDR:
//   VCC  → 3V3 do ESP32
//   GND  → GND do ESP32
//   D0   → GPIO 14
//   A0   → GPIO 34
//
// LED externo:
//   GPIO 5 ── resistor 220 Ω ── anodo do LED
//   catodo do LED ───────────── GND
//
// Observações:
//   - GPIO 34 é somente entrada, ideal para A0 do LDR.
//   - GPIO 5 pode ser usado como saída digital.
//   - Se o LED acender invertido, altere:
//
//       #define LDR_ESCURO_D0 LOW
//
//     para:
//
//       #define LDR_ESCURO_D0 HIGH
// ============================================================