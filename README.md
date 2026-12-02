# Manutenção do hotel

Laravel 12, Blade, Bootstrap 5 e MySQL. Requer PHP 8.2 ou superior.

## Instalar no WampServer

1. Extraia a pasta `hotel-manutencao`. No PowerShell, abra essa pasta e rode:

   ```powershell
   composer install --no-dev --optimize-autoloader
   Copy-Item .env.example .env
   curl.exe --fail --location https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css --output public/assets/bootstrap.min.css
   php artisan key:generate
   ```

   O download das dependências pode ser feito uma vez em outro computador. Nesse caso, transfira o projeto com `vendor` e `public/assets/bootstrap.min.css`. Execute a geração da chave e a configuração do banco no ambiente do hotel. Os arquivos de interface são servidos pelo Apache.

2. Crie o banco `hotel_manutencao` com codificação `utf8mb4` e uma conta MySQL com acesso a ele. Preencha os dados `DB_*` do arquivo `.env`. Habilite a extensão `pdo_mysql` no PHP do Apache e no PHP de linha de comando.

3. Execute as migrações e crie as contas da equipe:

   ```powershell
   php artisan migrate --force
   php artisan hotel:usuario
   ```

   Repita o último comando para criar contas de recepção, técnico e gestor. O gestor acessa o relatório e altera prazos. Técnicos e gestores podem assumir chamados.

4. Crie o VirtualHost do WampServer apontando para `C:/wamp64/www/hotel-manutencao/public`, ajustando o caminho à sua instalação. Habilite o módulo `rewrite_module` e permita a leitura do `.htaccess` em `public` com `AllowOverride FileInfo Indexes`. Garanta permissão de escrita em `storage` e `bootstrap/cache`. Configure `APP_URL` com o endereço usado pela equipe. Para acesso pela rede interna, permita o acesso apenas da sub-rede autorizada no Apache e no firewall.

5. Para o microfone no celular, configure **HTTPS com certificado confiável pelo aparelho**. Em HTTP no endereço IP da rede, os navegadores normalmente bloqueiam o microfone. No próprio servidor, `http://localhost` serve para testar a gravação. Para uso da equipe, configure HTTPS e acrescente `SESSION_SECURE_COOKIE=true` ao `.env`.

## Operação

- **Com IA:** digite o relato ou grave pelo microfone. Prepare e copie a mensagem. Para usar a gravação, baixe o arquivo e anexe-o manualmente a uma IA autorizada pelo hotel que aceite áudio. Cole o JSON retornado, confira o formulário e registre o chamado. O navegador mantém a gravação temporariamente na aba.
- **Manual:** informe os dados diretamente e registre. Funciona com o teclado mesmo quando o microfone está indisponível.
- **Atendimento:** assuma o chamado, registre o andamento, lance o motivo de espera quando houver e conclua com o serviço realizado e os minutos trabalhados. Lance apenas os minutos daquela atualização para evitar dupla contagem.
- **Relatório:** filtre os chamados pela data de abertura. O total de tempo soma os lançamentos dos chamados selecionados.

A primeira versão usa cadastro de contas por comando, ocupação informada no chamado e transferência manual para a IA. As notificações no celular e a conexão com Ollama ficam para uma etapa posterior.
