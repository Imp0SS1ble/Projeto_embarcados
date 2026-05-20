============================================================
PACOTE FINAL — CrudApp IoT ESP32 + LDR GPIO 34
============================================================

Objetivo:
Este pacote reúne os arquivos do site PHP/MySQL e o firmware ESP32 corrigido para leitura analógica de um divisor resistivo com LDR e resistor de 10 kΩ no GPIO 34.

Estrutura do pacote:

/chaves_ldr_gpio34_pacote_final
│
├── admin.php
├── dashboard.php              -> versão corrigida do painel
├── index.php
├── login.php
├── logout.php
├── register.php
├── seed.php
├── setup.sql
├── style.css
├── weather.php
│
├── api/
│   ├── device.php             -> API corrigida para receber/consultar dados
│   └── command.php            -> API corrigida para comandos
│
├── firmware/
│   └── esp32_ldr_gpio34_corrigido.ino
│
├── docs/
│   └── README_INSTALACAO_ORIGINAL.txt
│
└── original/
    ├── Codigo_colado_original.cpp
    └── dashboard_original.php

============================================================
CAMPOS PRINCIPAIS DO JSON DO ESP32
============================================================

O firmware envia os seguintes campos principais:

{
  "device_id": "esp32-01",
  "ldr_analog": 2870,
  "ldr_adc": 2870,
  "gpio34": 2870,
  "ldr_voltage": 2.31,
  "ldr_resistance": 4285.7,
  "luminosity": 70,
  "ldr_digital": 0,
  "dark": 0,
  "button": 0,
  "led": 0
}

O campo mais importante para o gráfico é:

  ldr_analog

============================================================
INSTALAÇÃO NO SERVIDOR
============================================================

1. Fazer backup do projeto atual:

   sudo cp -r /var/www/html/chaves /var/www/html/chaves_backup

2. Copiar os arquivos do pacote para o diretório do projeto:

   sudo cp -r chaves_ldr_gpio34_pacote_final/* /var/www/html/chaves/

3. Ajustar permissões:

   sudo chown -R www-data:www-data /var/www/html/chaves
   sudo chmod -R 755 /var/www/html/chaves

4. Reiniciar o Apache:

   sudo systemctl restart apache2

============================================================
TESTE DA API
============================================================

Após gravar o ESP32 e enviar dados ao servidor, testar no navegador:

   /chaves/api/device.php?device_id=esp32-01

A resposta deve conter:

   "ldr_analog": valor_variavel

Se ldr_analog variar, o envio do ESP32 e a API estão funcionando.
Se o gráfico não aparecer mesmo assim, limpar o cache do navegador com Ctrl + F5.

============================================================
LIGAÇÃO DO LDR
============================================================

Ligação considerada pelo firmware:

   3V3 ─── LDR ───●─── Resistor 10 kΩ ─── GND
                  │
                GPIO 34

Com essa ligação:

- Ambiente claro: tensão no GPIO 34 aumenta.
- Ambiente escuro: tensão no GPIO 34 diminui.

Caso a ligação esteja invertida, a lógica claro/escuro deve ser invertida no firmware.
