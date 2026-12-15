$apache = (Get-Process httpd | Select-Object -First 1).Path; $raiz = Split-Path (Split-Path $apache); "FastCGI no Apache: $(Test-Path (Join-Path $raiz 'modules\mod_fcgid.so'))"; "PHP CGI 8.4: $(Test-Path 'C:\php84\php-cgi.exe')" 
# Atualização do Rancho dos Canários

Aplique os arquivos deste pacote sobre a instalação que já recebeu as atualizações do MVP, identidade, PWA, dashboard, prioridade de hóspedes e correção desktop.

## Instalação

1. Faça backup do banco e da chave atual `APP_KEY`. Preserve a chave para manter links assinados e permitir a leitura dos dados criptografados.
2. Configure HTTPS com certificado confiável no computador e no celular. Use o endereço HTTPS no `APP_URL`. Configure o Apache para redirecionar navegação HTTP para HTTPS e mantenha o site atendido pelo diretório `public`. Com proxy reverso, a instalação deve configurar o proxy confiável e os cabeçalhos de protocolo antes do uso. Valide o endereço HTTPS antes de substituir os arquivos.
3. Extraia o pacote sobre a raiz do Laravel e execute:

   ```powershell
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan optimize:clear
   ```

   O pacote inclui `composer.lock` e as dependências. Se necessário, habilite as extensões PHP exigidas pelo Composer no PHP do terminal e do Apache. Mantenha `APP_DEBUG=false`.
4. Entre novamente. No primeiro acesso administrativo, adicione a chave ao aplicativo autenticador como código baseado em tempo e confirme o primeiro código. O código é exigido a cada novo login administrativo. Guarde a chave de recuperação fora do dispositivo. Para recuperar acesso perdido, um responsável com acesso autorizado ao banco deve limpar `totp_secret` e `totp_step` da conta afetada, revogar suas sessões e orientar o novo cadastramento.
5. Para IA, instale o Ollama no servidor e carregue um modelo local disponível. Configure, por exemplo, `RANCHO_OLLAMA_MODEL=qwen2.5:3b` no `.env` e limpe o cache de configuração. O Laravel consulta exclusivamente `127.0.0.1:11434`. O modo manual continua disponível. No navegador com reconhecimento local, habilite o microfone e instale o pacote de voz pt-BR quando solicitado.

## Escopo e validação

- A pesquisa rápida busca pelo protocolo, título, local ou descrição. Os filtros avançados começam recolhidos. O PDF usa o mesmo recorte da tela de relatório.
- O modal mantém as ações e o histórico começa recolhido. O detalhe também tem URL direta.
- A fila offline cobre a criação interna sem foto quando a tela Novo chamado já está aberta. O formulário armazena dados cifrados no IndexedDB, vinculados à conta, e envia ao servidor quando a conexão volta enquanto uma página autenticada do sistema estiver aberta. A fila permanece após fechar a página e retoma na próxima abertura autenticada. Fotos, formulário público e alterações de chamados existentes exigem conexão. Com a sessão vencida, a fila espera novo login na mesma conta. Teste interrupção após confirmação do servidor para observar a proteção contra protocolos duplicados.
- Sessões expiram após 20 minutos sem atividade de navegação e são vinculadas ao cookie do navegador e ao agente de usuário. Chamadas de atualização automática dos alertas e verificação de sincronização não renovam o prazo. O bloqueio de login aplica 15 minutos após cinco erros no mesmo e-mail e IP, além do limite de tentativas da rota. O acesso usa as permissões de administrador e dos setores existentes.
- O banco cifra chaves do autenticador, telefone e nome do hóspede. A migração converte os dados legados desses campos. Para reverter, use o backup. Logs de auditoria registram autenticação e requisições autenticadas concluídas em `storage/logs/rancho-audit-*.log`. Consulte o histórico do chamado para detalhes das alterações. Defina as permissões dos arquivos de log e backups no servidor.
- A transcrição em tempo real depende de suporte local do navegador e do idioma pt-BR. A IA gera uma proposta editável com pelo menos 20 caracteres no relato. O registro exige confirmação.

## Setup de desenvolvimento no WampServer

1. Preserve o `.env` e a `APP_KEY` usados pelo projeto. Em uma instalação nova, copie `.env.example`, configure o banco de desenvolvimento e rode `php artisan key:generate`.
2. Configure `APP_ENV=local` no `.env`. Opcionalmente, defina `RANCHO_LICENSE_INSTALLATION=rancho-dev`. Deixe `RANCHO_LICENSE_PUBLIC_KEY` ausente para usar o caminho de desenvolvimento.
3. Na raiz do projeto, execute:

   ```powershell
   composer install --no-dev --optimize-autoloader
   php artisan optimize:clear
   php artisan hotel:setup
   php artisan hotel:usuario
   ```

   O setup executa as migrações, gera uma chave local e ativa uma licença até o último dia do mês correspondente 12 meses após a ativação. Para trocar a validade, rode `php artisan hotel:setup --validade=AAAA-MM-DD`, substituindo pela data desejada. O comando está disponível apenas com `APP_ENV=local`. As chaves de desenvolvimento ficam em `storage/app` e devem ficar fora da produção.
4. Abra `/entrar` para o painel existente ou `/login` para habilitar o cadastro offline no aparelho. O PHP do terminal e do Apache precisa da extensão OpenSSL. Utilize HTTPS com certificado confiável para testar em celulares na rede.

## Licença de produção e renovação

1. Configure `APP_ENV=production`, `APP_DEBUG=false`, o endereço HTTPS em `APP_URL`, e `RANCHO_LICENSE_INSTALLATION` com o identificador acordado, por exemplo `rancho-dos-canarios`.
2. No computador de emissão da WebServicesBSB, gere as chaves de produção:

   ```powershell
   openssl genpkey -algorithm RSA -aes-256-cbc -pkeyopt rsa_keygen_bits:3072 -out rancho-privada.pem
   openssl pkey -in rancho-privada.pem -pubout -out rancho-license-public.pem
   ```

   Guarde a chave privada com o fornecedor. Coloque a chave pública no servidor em `storage/app/rancho-license-public.pem` ou informe um caminho absoluto fora de `public` em `RANCHO_LICENSE_PUBLIC_KEY`. Habilite OpenSSL e execute `php artisan migrate --force` e `php artisan optimize:clear`.
3. No computador de emissão, disponibilize a senha da chave privada na variável de ambiente `RANCHO_SIGNING_PASSPHRASE` para o processo de emissão. Informe o identificador e a data acordada para a ativação inicial. O emissor calcula o último dia do mês correspondente 12 meses depois:

   ```powershell
   php scripts/emitir-licenca.php rancho-dos-canarios --ativacao=AAAA-MM-DD rancho-privada.pem
   ```

4. Abra `/licenca/renovar` no endereço HTTPS do Rancho e cole o código. O sistema registra a ativação e usa a validade assinada pelo fornecedor. Repita com o novo código quando houver renovação. Códigos prévios configurados no `.env` continuam válidos como configuração inicial até a primeira ativação pelo formulário, quando passam a prevalecer as informações do banco.

Durante os 30 dias anteriores ao vencimento, o aviso aparece nas segundas-feiras. A licença expira à meia-noite de Brasília após o último dia de validade. O painel e as rotas operacionais ficam bloqueados, com acesso à renovação e à saída. A ativação de um novo código preserva os dados e permite sincronizar novamente.

## Uso no celular

- O primeiro login em `/login` exige conexão com o servidor e emite um token Sanctum para o aparelho, válido por sete dias. Administradores usam o autenticador já cadastrado. Para cadastrar o autenticador, faça primeiro o login pelo painel em `/entrar`.
- O cadastro em `/cadastro` pode ser reaberto sem rede após o primeiro login e o carregamento do aplicativo. Use-o por até 72 horas desde a última validação online, limitado pelo vencimento do token e da licença. O navegador verifica a assinatura da licença e detecta atrasos do relógio em relação ao último horário registrado.
- Rascunhos de chamados internos sem foto ficam cifrados no IndexedDB e associados à conta. A sincronização retoma quando a conexão volta com o aplicativo aberto. O protocolo só é emitido pelo servidor. Alterações de chamados existentes, fotos e pedidos públicos por QR exigem rede. A fila da tela interna tradicional continua disponível para quem já estava no formulário da equipe.
- Sair remove o acesso local. Com conexão, também revoga o token usado pelo aparelho. Sem conexão, a remoção local funciona imediatamente e o token anterior expira no servidor em até sete dias. O servidor aplica suas próprias regras de autenticação e de licença em cada sincronização.

## Homologação desta versão

| Item | Situação nesta entrega | Validação no ambiente do Rancho |
| --- | --- | --- |
| Chamados, perfis, protocolo e histórico | Presentes no ZIP de origem | Executar o fluxo completo de cada perfil, incluindo devolução, aprovação, encerramento e concorrência ao assumir. |
| QR codes, filtros, PDF e avisos | Presentes no ZIP de origem | Testar QR em suítes distintas, conferir recorte do PDF e entrega de avisos por setor com ntfy. |
| IA, segurança e recuperação | Código já presente | Testar Ollama, 2FA, expiração de sessão, permissões, HTTPS e restauração em cópia do banco e das fotos. |
| Cadastro offline | Login dedicado, token Sanctum e cache do formulário estático. | Instalar no Android e no iPhone. Reabrir o cadastro sem rede, registrar um chamado sem foto, reconectar e conferir o protocolo. Simular 72 horas sem validação. |
| Licença | Bloqueio, emissão e renovação implementados | Homologar com chave de teste, código válido, expirado, adulterado, de outra instalação e renovado. Cobrir login, QR de hóspede, sincronização, PDF e `hotel:avisos`. Conferir que a renovação mantém os dados. |

O aceite em produção depende da execução de um chamado completo no ambiente definitivo.
