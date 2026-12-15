# Hotel Fazenda | Atualizar o MVP

Este pacote complementa o projeto Laravel já instalado. Inclui os arquivos alterados e as migrações de cadastros e do fluxo de chamados. O Laravel executa apenas as migrações pendentes.

## WampServer

1. Faça backup do banco MySQL, do arquivo `.env` e de `storage/app` antes de aplicar a atualização. Use uma cópia do banco para homologar primeiro. Se precisar desfazer a atualização, restaure o banco e os arquivos da mesma cópia.
2. Extraia os arquivos na raiz do projeto Laravel, mantendo as pastas. Deixe o Apache apontando para `public`.
3. No terminal, execute:

   ```powershell
   composer update bacon/bacon-qr-code --with-dependencies --no-dev
   php artisan migrate --force
   php artisan optimize:clear
   php artisan route:list
   ```

   Se o projeto ainda estiver sem dependências ou sem `composer.lock`, rode `composer install --no-dev --optimize-autoloader` no lugar do primeiro comando. O QR usa a extensão XMLWriter do PHP. Use PHP 8.2 ou superior e mantenha `pdo_mysql`, `fileinfo` e `mbstring` habilitadas. Para até cinco fotos de 5 MB por chamado, configure o PHP com `upload_max_filesize=6M`, `post_max_size=32M` e `max_file_uploads=5` ou valores superiores. Reinicie o Apache se alterar o PHP.
4. Preserve `public/assets/bootstrap.min.css` da instalação anterior. Caso ele ainda não exista, baixe-o uma vez com o comando a seguir. Depois da instalação, o Bootstrap, a foto de fundo e os scripts são servidos pelo Apache local.

   ```powershell
   curl.exe --fail --location https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css --output public/assets/bootstrap.min.css
   ```

## Configuração do hotel

- Configure um endereço fixo acessível pelos aparelhos da equipe e pelo Wi-Fi dos hóspedes. Use esse endereço no `APP_URL` e ao gerar os QR codes. Os links assinados usam o endereço de acesso ao painel no momento da geração. Mudanças de domínio, protocolo ou chave do aplicativo exigem novos QR codes.
- Em **Cadastros**, registre as suítes, piscinas e demais locais com a identificação usada no hotel. Abra **Ver QR code** em cada suíte e use a impressão do navegador para gerar as placas. Áreas comuns são selecionadas no chamado interno.
- Cadastre administradores e funcionários e atribua cada operacional a um setor. A migração associa os técnicos existentes a Manutenção. As contas antigas de recepção continuam operacionais e o administrador pode definir o setor na tela de cadastros.
- O sistema cria os setores **Manutenção** e **Governança** e os tipos iniciais de solicitação. O administrador pode criar outros tipos e decidir quais aparecem para hóspedes.
- Use HTTPS confiável nos celulares para login da equipe e uso do microfone. O cadastro manual funciona sem o complemento de IA local. Para configurar o controle do complemento, veja a seção do Painel Master abaixo.
- Faça cópias periódicas do banco MySQL e de `storage/app`, que também contém as fotos dos chamados. Guarde a chave `APP_KEY` com a configuração da instalação.

## Atualizar o login por celular ou apelido

1. Faça backup do banco. Em homologação, rode `php artisan migrate` com o mesmo `APP_KEY` da instalação. A migração preenche os apelidos e indexa apenas telefones válidos e exclusivos. Não redefine senhas.
2. Em **Cadastros → Funcionários**, confira o apelido de cada conta e informe à equipe antes da atualização. Usuários com telefone ausente, inválido ou repetido entram pelo apelido até a correção no cadastro. O setor é atribuído separadamente, na mesma lista.
3. No site e no app, entre com o apelido ou com os mesmos dígitos do celular cadastrado. Hífens, espaços e parênteses são opcionais. O DDD precisa ser informado se já constar no cadastro.
4. As novas senhas da equipe têm seis caracteres, com pelo menos uma letra e um número. Administradores continuam com senha de pelo menos 12 caracteres e mantêm a verificação em duas etapas no ambiente instalado.
5. O Administrador Master entra pelo apelido reservado `master`, com a senha forte de login já cadastrada. O `RANCHO_MASTER_EMAIL` continua no servidor apenas para identificar a conta; a senha usada para autorizar ações no Painel Master não muda. Para uma instalação nova, configure o e-mail reservado e use `php artisan hotel:usuario --master`.
6. Feche todas as janelas do app instalado e reabra com conexão para receber o novo formulário. Os dados offline existentes não são apagados.

## Gerar o hash da senha do Painel Master

Esta etapa configura o acesso ao controle do complemento de IA. Use uma senha exclusiva do Master, diferente da senha de login e sem reutilizar o hash do banco.

1. No PowerShell, execute o bloco abaixo. Digite uma senha de 16 a 72 caracteres ASCII. A senha não aparece enquanto você digita, e o comando imprime apenas o hash.

   ```powershell
   $senha = Read-Host 'Nova senha Master' -AsSecureString
   $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($senha)
   try {
       [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr) | php -r 'echo password_hash(rtrim(stream_get_contents(STDIN), chr(13).chr(10)), PASSWORD_DEFAULT), PHP_EOL;'
   } finally {
       [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)
   }
   ```

   Se `php` não estiver no PATH, substitua `| php -r` por `| & 'C:\xampp\php\php.exe' -r` no XAMPP ou pelo caminho do `php.exe` da sua instalação do WampServer.

2. No `.env`, configure o e-mail da conta administrativa Master e cole o hash inteiro, incluindo o `$` inicial, entre aspas simples. Nunca coloque a senha original nesse arquivo nem envie o hash ao GitHub.

   ```dotenv
   RANCHO_MASTER_EMAIL=master@exemplo.com
   RANCHO_MASTER_PASSWORD_HASH='cole_o_hash_aqui'
   ```

3. Na raiz do Rancho, rode `php artisan config:clear` e recarregue a página. No **Painel Master → Complemento de IA local**, confirme com a senha original, não com o hash. A geração do hash não ativa a IA.

## Testar o aplicativo sem rede

1. No celular, abra o aplicativo instalado pelo endereço HTTPS do Rancho e entre normalmente. Aguarde **Acesso offline preparado neste aparelho**. Se estiver usando o navegador em vez do aplicativo instalado, clique em **Preparar acesso offline** depois do login.
2. Com o app instalado aberto, desligue o Wi-Fi e os dados móveis. O Rancho abre a tela offline automaticamente sem encerrar a sessão. Se você estiver preenchendo um formulário, o app mantém a tela aberta para preservar o texto. Confira **Meus chamados** e teste um andamento ou um novo chamado, conforme as permissões do perfil. O registro fica em **Envios pendentes** até o servidor confirmar.
3. Religue a rede do Rancho e mantenha o aplicativo aberto. O envio ocorre automaticamente e mostra **Dados sincronizados com o servidor.** quando não restarem pendências. No chamado, abra **Histórico do Chamado** para conferir o nome da pessoa e o identificador do app que enviou. O identificador é do navegador/app e não é o número de série do aparelho.
4. O modo offline usa os dados já sincronizados e vale por até 72 horas. Sair desconecta a conta no aparelho sem apagar os rascunhos locais. O modo offline não substitui o painel completo, relatórios ou funções administrativas.
5. Em homologação, com o celular ainda conectado à rede, pare apenas o MySQL/MariaDB. O app já preparado deve abrir o modo offline após as duas verificações falharem. Grave um andamento de teste, religue o banco e confirme que aparece uma única vez no histórico. Não pare o banco de produção para fazer esse teste.

## Avisos nos celulares

1. Disponibilize um servidor **ntfy** na rede interna (na mesma máquina ou em outro computador da rede). Restrinja o acesso aos canais, com uma credencial de publicação para o Laravel e acesso de leitura para os funcionários dos respectivos setores.
2. Informe a URL do servidor e o token em `.env` e limpe o cache com `php artisan optimize:clear`.

   ```dotenv
   HOTEL_NTFY_URL=https://avisos.intranet
   HOTEL_NTFY_TOKEN=token-do-publicador
   ```

3. Em **Cadastros → Setores**, informe o nome do canal de cada equipe. Nos aparelhos, instale o app ntfy, inscreva o funcionário no canal correspondente e habilite as notificações.
4. No Agendador de Tarefas do Windows, configure a execução de `php artisan hotel:avisos` a cada minuto, com o executável PHP do WampServer e a pasta do projeto como diretório inicial.
5. Abra um chamado real de teste, execute o comando e confira a notificação no Android, inclusive com a tela bloqueada e o aparelho no Wi-Fi. No iPhone, mantenha a fila do painel como referência. A entrega imediata em segundo plano com ntfy no iOS depende de serviços externos.

O aviso contém protocolo, local, prioridade e link para o painel. O banco mantém o registro mesmo se o serviço de avisos estiver indisponível. Uma falha de publicação é tentada novamente na próxima execução.

## Roteiro de homologação

1. Abra dois QR codes de suítes distintas no celular. Confira o local identificado e envie um pedido de manutenção com foto e um pedido de toalhas. Verifique protocolos diferentes, prioridade alta para manutenção e média para toalhas.
2. Sem login, tente abrir o link de detalhes do chamado. Confirme que ele exige login.
3. Abra um chamado interno na piscina. Com duas contas do setor, tente assumir simultaneamente. Somente uma deve conseguir. Confirme que o chamado ainda está Aguardando até o responsável iniciar.
4. Altere prioridade e responsável como administrador. Tente definir prioridade baixa em pedido de hóspede. O sistema deve impedir.
5. Inicie, registre um impedimento, retome e envie a resolução. Confirme que o operacional não consegue aprovar. Em **Aprovações**, devolva com motivo, envie nova solução e aprove. Confira datas, executor, aprovador e histórico.
6. Encerre outro chamado por duplicidade, com motivo e referência a um protocolo aberto. Filtre por **Concluído** e confira a referência.
7. No formulário do hóspede, interrompa a conexão durante um envio e confira que o texto permanece na tela. No mesmo formulário, repita o envio e confirme que é emitido apenas um protocolo.
8. Volte à fila em outro dia e confirme que os chamados pendentes continuam aparecendo. Teste os filtros e os relatórios.

## Fotos na abertura manual

1. Atualize a aplicação e execute `php artisan migrate` no ambiente de homologação. A migração mantém a foto antiga e acrescenta as demais à abertura manual. Inclua o armazenamento privado da aplicação nos backups.
2. Confira no PHP que atende ao Apache, não só no PHP de terminal: `upload_max_filesize = 5M` ou mais, `post_max_size = 32M` ou mais e `max_file_uploads = 5` ou mais. Reinicie o Apache depois de alterar o `php.ini`. Se houver proxy, verifique também o limite do corpo da requisição.
   O mesmo limite se aplica a **Chamados Off-line**: o clipe ao lado do título permite câmera, galeria e prévia. Sem conexão, as fotos ficam na fila criptografada do aparelho com o chamado. Depois de atualizar, abra o PWA online para baixar os arquivos novos antes de testar sem rede; não limpe os dados do aplicativo se houver envios pendentes.
3. Em **Novo chamado → Manual**, perfis que já podem anexar fotos encontram **Anexar fotos**, com câmera e galeria nos navegadores compatíveis. É possível conferir e remover fotos antes de registrar, até cinco por chamado, JPEG, PNG ou WebP de até 5 MB cada. O servidor confere os arquivos e só libera a visualização a perfis com acesso ao chamado. A abertura da Recepção mantém a regra sem fotos.
4. Para homologar, teste no celular uma foto recém-tirada, mais duas da galeria, a remoção pela prévia e o registro. Confira as imagens no detalhe com uma conta autorizada. O envio múltiplo é do cadastro online; não use o modo offline como fila de fotos.

## Apelidos de acesso

Novos cadastros recebem um apelido curto baseado no nome real. Por exemplo, João Silva pode receber `joaos` e José Silva Sousa, `joses`. Quando a combinação não é adequada, o sistema usa outra inicial do próprio nome, o primeiro nome sozinho ou um apelido neutro. Se o apelido já estiver em uso, acrescenta apenas o número necessário (`joaos2`, `joaos3`). O apelido aparece ao salvar e na lista de funcionários. Contas existentes mantêm seu apelido, e o login por celular não muda.

## Chamados Off-line: abertura simplificada

- No app, abra **Chamados Off-line**. O novo formulário mostra foto opcional (quando permitida para o perfil), título e descrição, nessa ordem. Os campos de classificação são preenchidos durante a triagem no servidor.
- Quando a rede voltar, o sistema envia os registros guardados neste aparelho. A lista de pendências foi mantida; os chamados e procedimentos continuam disponíveis no sistema conectado. Rascunhos já guardados continuam na fila.
- O ajuste não cria migração. Ao atualizar o servidor, feche todas as janelas do aplicativo e reabra com conexão para receber a nova tela; não limpe os dados do app, pois isso removeria rascunhos locais.

### Testar a retomada automática

- Em um ambiente de teste, entre no app e confirme que o acesso off-line está preparado. Deixe o Wi-Fi ligado e pare apenas o MySQL do ambiente de teste.
- Em **Chamados Off-line**, registre um chamado. Ligue o MySQL novamente com o app aberto. Aguarde o envio e a mensagem **Dados sincronizados com o servidor** no sistema online. Confirme que foi criado um único chamado.
- Se houver algo sendo preenchido ou um envio a revisar, o app mantém a tela aberta para preservar o trabalho. Se o login web tiver vencido, o sistema pede a autenticação normal.
- Depois de atualizar o servidor, feche todas as janelas do Rancho e reabra o app conectado para receber a atualização. Não limpe o armazenamento do navegador com chamados pendentes.

## Guia de primeiro acesso pelo celular

- No primeiro acesso autenticado em tela móvel, o guia aparece conforme as permissões da conta. É possível fechar e reabrir pelo botão **Guia do primeiro acesso**. O app de **Chamados Off-line** também tem uma orientação própria. Não há migração nova nesta atualização.
- O link **Primeiro acesso? Guia e certificado** aparece antes do login. Se o ambiente usa uma CA privada, copie **somente** o arquivo público `rancho-ca.cer` para `storage/app/private/rancho-ca.cer` na raiz do projeto. O instalador do Rancho costuma gerar esse arquivo em `%LOCALAPPDATA%\RanchoCanarios\tls\rancho-ca.cer`, no perfil Windows que executou a instalação. Confirme que é a CA da instalação atual. Nunca copie a chave privada nem o certificado do servidor nesse caminho. Com certificado já confiável no aparelho, não é preciso instalar ou publicar a CA.
- Exemplo no PowerShell, a partir da raiz do projeto:

  ```powershell
  New-Item -ItemType Directory -Force .\storage\app\private | Out-Null
  Copy-Item "${env:LOCALAPPDATA}\RanchoCanarios\tls\rancho-ca.cer" .\storage\app\private\rancho-ca.cer
  Get-FileHash .\storage\app\private\rancho-ca.cer -Algorithm SHA256
  ```

- A página **/primeiro-acesso** mostra a impressão digital SHA-256 e libera o download só se o arquivo for um certificado raiz válido. Se o celular ainda não confia no HTTPS do Rancho, distribua antecipadamente o certificado público e a impressão digital por canal oficial já confiável. Não contorne o aviso do navegador nem publique uma versão HTTP do download. Se o arquivo de origem estiver em PEM, compare com a impressão da página ou do arquivo DER baixado: o hash do arquivo textual PEM difere do certificado DER.
- Depois da atualização, feche e reabra o app conectado. Não limpe os dados, para preservar os rascunhos locais.


## Backup e restauração no XAMPP

1. Em **Permissões**, marque **Gerenciar backup e restauração** somente para os perfis que podem guardar e recuperar uma cópia completa do banco. A conta Master já tem acesso. Em **Backup**, o botão **Criar backup agora** faz uma cópia local. Não há download público nem envio externo.
2. Os arquivos `.sql` e `.sql.json` ficam juntos, na pasta privada do servidor. No painel é possível digitar uma subpasta; o Rancho a cria ao gravar. Para usar outro disco no Windows, configure no `.env` uma raiz privada, por exemplo `RANCHO_BACKUP_ROOT=D:/RanchoBackups`. A opção padrão é `storage/app/private/backups` **somente se estiver fora da raiz web**. Se o Apache publica `C:/xampp/htdocs`, informe `RANCHO_BACKUP_WEB_ROOT=C:/xampp/htdocs` e use uma pasta fora dela. Permita acesso só ao serviço do Apache, à conta que roda o agendador e aos administradores autorizados. Não coloque a pasta em nenhuma área servida pelo Apache.
3. Se necessário, informe `RANCHO_BACKUP_DUMP_BINARY=C:/xampp/mysql/bin/mysqldump.exe` e `RANCHO_BACKUP_CLIENT_BINARY=C:/xampp/mysql/bin/mysql.exe`. Após editar o `.env`, execute `php artisan config:clear`. A rotina requer MySQL/MariaDB local, tabelas InnoDB e a conta do sistema com leitura no banco do Rancho.
4. Para cópia diária, escolha o horário (Brasília) no painel. No **Agendador de Tarefas** do Windows, crie uma tarefa repetida a cada minuto: programa `C:\xampp\php\php.exe`, argumentos `artisan schedule:run`, campo **Iniciar em** igual à pasta do projeto. Use uma conta com acesso à pasta e configure a tarefa para não iniciar nova instância se já estiver executando. O Windows precisa estar ligado; depois do horário, a primeira execução no mesmo dia tenta fazer a cópia.
5. Para testar restauração, o administrador do MySQL providencia um banco vazio separado (só letras e números, por exemplo `ranchorestauracao`) e uma conta exclusiva com permissões apenas nele, sem poder conceder privilégios a terceiros. Configure `RANCHO_BACKUP_RESTORE_DATABASE`, `RANCHO_BACKUP_RESTORE_USERNAME` e `RANCHO_BACKUP_RESTORE_PASSWORD`. Em **Backup**, escolha a cópia, digite o nome do destino e confirme com a senha do Rancho. Se o painel estiver indisponível, o operador do servidor pode usar `php artisan rancho:restaurar NOME-DO-ARQUIVO.sql ranchorestauracao`, opcionalmente com `--pasta=nome`. Nenhum desses comandos muda o banco ativo; valide a cópia primeiro. Não é aceito carregar SQL de fora pelo painel.
6. Backup do banco não guarda fotos, anexos, `.env` nem certificados. Faça cópias separadas do armazenamento privado e guarde a `APP_KEY` original com segurança: ela é necessária para validar a cópia e ler campos criptografados. A cópia SQL não é criptografada por este módulo; use disco protegido e uma segunda cópia em local seguro. O Rancho não apaga cópias automaticamente.


## Pesquisa, filtros e exportação

- Nas filas de chamados, a busca fica no cabeçalho, com lupa. Use **Filtrar** para ver as opções de status, prioridade, responsável e datas. É possível combinar texto com os demais filtros.
- O cartão **Exigem atenção** abre os chamados ainda em atendimento que estão atrasados, críticos ou marcados como importantes. Um chamado aparece uma vez, mesmo quando atende a mais de uma dessas condições.
- **Exportar CSV** fica em **Relatório de manutenção**, ao lado do PDF, e usa o recorte selecionado. Sem filtros, o recorte são os últimos 30 dias, incluindo hoje. O CSV respeita a permissão de exportar e de consultar todos os chamados.

## Fila de chamados: prioridade e anexos

- Faça backup e rode `php artisan migrate` ao atualizar. A migração dos indicadores adiciona índices de consulta ao histórico existente.
- Na fila ativa a ordem é Importante, Crítica, Alta, Média e Baixa. Quando o prazo vence, a Baixa sobe um nível na fila e a Média disputa a faixa da Alta, ficando à frente de Altas ainda no prazo. A prioridade gravada não muda por causa do atraso. Entre chamados da mesma faixa, atrasados e aberturas mais antigas vêm primeiro. Chamados concluídos ou aguardando aprovação não passam à frente das pendências de execução.
- Administradores/gestores e chefes de setor com permissão para prioridade podem marcar um chamado de seu escopo como Importante. A marcação eleva para Alta (ou mantém Crítica). Desmarcar não reduz o nível atual. Pedidos de hóspedes permanecem importantes. O histórico registra a mudança e o responsável.
- Os selos de origem aparecem quando há registro de abertura pelo Atendente IA ou de sincronização off-line. Consultar ou anotar em um chamado existente não muda sua origem.
- No formulário web ou no PWA conectado, o clipe ao lado do título abre Câmera ou Galeria. Também é possível arrastar fotos no computador. São até cinco JPEG, PNG ou WebP, de até 5 MB cada, nos perfis que já têm acesso a fotos. O modo Chamados Off-line continua com o fluxo simples de uma foto; abrir o seletor ou tirar a foto não envia nada até registrar.

## Detalhes e encerramento de chamados

- **Fechar** no cabeçalho só fecha a janela de detalhes. **Fechar chamado** muda o status para Concluído e registra a data no histórico. Chamados concluídos saem da fila padrão e continuam disponíveis no filtro de status e em Relatórios; não são excluídos. Não há botão separado para arquivar.
- Para encerrar por duplicidade, selecione na lista ou digite o protocolo de outro chamado aberto ao qual você tenha acesso, e registre a justificativa.
- As ações de edição, prioridade e prazo respeitam o perfil e as permissões do gestor/administrador. A atribuição em chamado pendente de triagem exige prazo definido ou SLA configurado para sua prioridade.

### Erro «The payload is invalid» após inserir usuários por SQL

A coluna `users.phone` usa criptografia do Laravel. O login por celular também exige o índice `phone_login_key` criado pelo sistema. Prefira **Cadastros** ou o comando interativo `php artisan hotel:usuario` para cadastrar novas contas.

Na pasta do projeto, usando a mesma configuração do site:

1. Rode `php artisan hotel:corrigir-telefones` para simular e identificar registros afetados. O comando não imprime telefones.
2. Faça um backup do banco e suspenda novas importações/edições de usuários durante o reparo.
3. Rode `php artisan hotel:corrigir-telefones --aplicar`.
4. Reabra **Cadastros** e verifique o acesso por celular de uma conta reparada.

Para limitar a uma lista confirmada de usuários, acrescente `--id=42 --id=43` (exemplo) tanto na simulação quanto na execução. Não presuma que os últimos IDs pertencem ao lote.

O comando corrige somente números reconhecíveis gravados em texto simples. Não altera contas Master, senhas ou apelidos. Números duplicados, índices divergentes e valores que não podem ser identificados ficam para revisão. Não gere uma nova `APP_KEY`: mantenha a chave original da instalação.

## Sessão de acesso da equipe

A sessão web usa 72 horas de inatividade por padrão. Se o `.env` existente tiver outro valor em `SESSION_LIFETIME`, ajuste para `SESSION_LIFETIME=4320` (minutos) e rode `php artisan config:clear`. A verificação em duas etapas e o prazo do acesso offline continuam separados. Abra o app com conexão para baixar a atualização, sem limpar os dados locais.
