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

- **Manual (modo padrão):** informe título e descrição, com exemplos de preenchimento opcionais, e registre.
- **Com IA (complemento):** digite ou dite o relato para gerar um rascunho. Confira o formulário antes de registrar.
- **Atendimento:** assuma o chamado, registre o andamento, lance o motivo de espera quando houver e conclua com o serviço realizado e os minutos trabalhados. Lance apenas os minutos daquela atualização para evitar dupla contagem.
- **Relatório:** filtre os chamados pela data de abertura. O total de tempo soma os lançamentos dos chamados selecionados.

## Complemento opcional: Atendente IA local

Uma única versão atende os dois cenários. Por padrão, a abertura usa título e descrição
com exemplos fixos, editáveis, sem consulta a modelo. Busca, notificações, protocolo
e cadastro offline continuam disponíveis. O ditado no formulário de abertura fica
oculto nesse modo; o ditado de andamento, quando disponível no dispositivo, é independente
do Atendente IA.

Para habilitar o complemento por instalação, após aprovação do cliente:

1. No ambiente privado do servidor, configure `RANCHO_MASTER_EMAIL` com a conta ativa
   de administrador do responsável técnico. Configure `RANCHO_MASTER_PASSWORD_HASH`
   com o hash gerado por `password_hash` do PHP para uma **senha Master exclusiva**,
   distinta da senha da conta. Armazene o hash entre aspas simples no `.env`; não
   versione o arquivo nem compartilhe a senha. O login e a verificação em duas etapas
   continuam sendo exigidos conforme as regras do Rancho.
2. Configure `RANCHO_OLLAMA_MODEL` com um modelo instalado no Ollama acessível a partir
   do PHP pelo endereço de loopback `127.0.0.1:11434`. Configure o próprio Ollama para
   [operar sem recursos de nuvem](https://docs.ollama.com/faq#how-do-i-disable-ollama-s-cloud-features) (`OLLAMA_NO_CLOUD=1`), não exponha a porta na internet e
   valide em homologação a disponibilidade e o desempenho do modelo. Se o PHP estiver
   hospedado fora do Rancho, o loopback aponta para o servidor do PHP, não para o PC do
   cliente. É necessária uma solução privada de conectividade validada separadamente
   ou instalar o Ollama no ambiente do PHP.
3. Atualize o cache de configuração do Laravel (`php artisan config:clear`, seguido de
   `php artisan config:cache` se adotado na instalação). Como Master, abra **Painel
   Master → Complemento de IA local**, selecione a modalidade e confirme com a senha
   exclusiva. **Avaliação de 30 dias** começa na primeira ativação e não reinicia ao
   desativar ou alternar a modalidade. No fim, o sistema bloqueia somente a IA. Use
   **Contratada** após aprovação comercial, ou **Desativada** se o cliente não quiser.
   O modo contratado não tem prazo de avaliação, mas exige licença ativa do Rancho.
   A Visão geral do administrador mostra a validade do sistema separada do status
   e das datas da avaliação de IA. Valide o Ollama em homologação.
4. O painel grava a modalidade e o início da avaliação em
   `storage/app/rancho-control/local-ai.enabled`, fora do banco. Preserve essa pasta
   em atualizações e backups. Restrinja a escrita à aplicação e à operação autorizada.
   Sem o arquivo, a IA fica desligada. Uma ativação antiga exige que o Master escolha
   a modalidade novamente antes de usar a IA. Alterações no banco,
   incluindo perfis e provedores antigos, não ligam o complemento. Acesso a arquivos
   do servidor é uma permissão de infraestrutura distinta. Em ambiente com vários
   servidores PHP, use armazenamento privado compartilhado ou um único nó.

Provedores externos configurados em versões anteriores não são consultados nesta
versão. Nenhum dado legado é apagado. Com o complemento desligado, menus, busca e
rotas protegidas não disponibilizam o Atendente IA, a geração de rascunho ou o MCP.

## Perfis, conta Master e relatório

Execute `php artisan migrate` ao atualizar. Os quatro perfis existentes começam com
as mesmas permissões padrão de antes. Em **Permissões → Perfis de acesso**, o
administrador pode editar esses padrões ou criar perfis de Recepção, Executor e
Chefe de setor. A coluna **Do perfil** mostra os padrões do perfil selecionado;
as exceções individuais de permissão ou negação continuam separadas.

O e-mail reservado em `RANCHO_MASTER_EMAIL` identifica a conta de operação técnica.
Use o apelido fixo `master` e a senha forte já cadastrada para entrar e usar o Painel Master. A conta não aparece em cadastros de
funcionários, permissões individuais nem como opção de responsável. As ações antigas
continuam no histórico e na auditoria.

**Relatório → Exportar PDF** usa os mesmos filtros aplicados na tela, sem limitar às
linhas da página atual. Se não houver filtros, a tela e o PDF usam os últimos 30
dias corridos pela data de abertura, incluindo hoje.
