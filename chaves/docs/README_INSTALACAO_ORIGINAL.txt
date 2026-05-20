Template sem previsão do tempo — CrudApp IoT

Arquivos alterados:
- style.css: novo visual Industrial Command Center.
- index.php: página inicial sem atalhos de clima/previsão do tempo.
- dashboard.php: novo painel operacional ESP32 + LDR + LED GPIO 5.
- admin.php: painel administrativo redesenhado.
- login.php: tela de login redesenhada e sem botão de tema duplicado.
- register.php: tela de cadastro redesenhada e sem botão de tema duplicado.
- weather.php: módulo desativado; redireciona para dashboard.php.

Instalação recomendada:
1. Fazer backup do projeto atual:
   sudo cp -r /var/www/html/chaves /var/www/html/chaves_backup

2. Enviar os arquivos deste pacote para:
   /var/www/html/chaves/

3. Ajustar permissões:
   sudo chown -R www-data:www-data /var/www/html/chaves
   sudo chmod -R 755 /var/www/html/chaves

4. Reiniciar Apache:
   sudo systemctl restart apache2

Observação:
Se existir no arquivo includes/header.php algum link para weather.php ou Previsão do Tempo, remova esse item do menu manualmente, pois o header.php não foi enviado neste pacote.
