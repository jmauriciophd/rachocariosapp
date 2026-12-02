# Verificação dos requisitos 13 e 14 e do fluxo de atendimento

## Resultado no código

| Requisito | O que havia | Nesta versão |
| --- | --- | --- |
| Atendente IA | Geração de rascunhos na abertura por Ollama opcional. | Menu e conversa com histórico por usuário, Enter, sugestões, ditado local quando suportado, fotos para abertura e leitura de documentos. Rascunhos editáveis com confirmação ou cancelamento. |
| Chamados no chat | Abertura pelo formulário existente. | Abertura com protocolo e link, consulta de situação, lista de atribuídos, registro de andamento e aprovação de resolução, com as mesmas permissões e transições usadas pelo painel. |
| Busca e base documental | Ausentes. | Busca conjunta em chamados visíveis e em publicações internas. Administradores publicam procedimentos, normas, tutoriais e FAQs, com extração de texto de PDF, DOCX, XLSX, TXT e CSV. |
| Provedores e contingência | Ollama via configuração e tela de diagnóstico. | Painel de provedores com Ollama, OpenAI, Claude e Gemini; chave cifrada. Busca interna, consulta e ações confirmadas continuam disponíveis no modo manual. O formulário antigo troca para manual quando seu Ollama fica indisponível. |
| MCP | Ausente. | Endpoint JSON-RPC autenticado de uso interno em `POST /interno/mcp`, com `initialize`, `tools/list` e `tools/call`. Inclui as seis ferramentas solicitadas. Chamadas de escrita retornam uma revisão para confirmar no Rancho. |
| Histórico e indicadores | Registros de eventos dos chamados. | Conversas e cargas do assistente cifradas, eventos de auditoria e indicadores de uso, avaliações, procedimentos encontrados e projeção de tempo economizado. |
| PWA e rede | Manifesto, service worker e fila para abertura sem foto. | Botão de instalação, busca offline no recorte de chamados atribuídos, histórico e procedimentos. Fila de novas solicitações e andamentos com anexos, envio ao retornar a conexão e atualização dos protocolos. Indicadores de conexão, IA e sincronização. |
| Atendimento e execução | Perfis gerais, filtros, atribuição e aprovação. | Recepção abre com título e descrição e altera esses dados enquanto aguarda triagem. Executor visualiza chamados atribuídos. A fila geral e exportação CSV exigem autorização. |
| Chefe de setor e triagem | Atribuição e validação pelo administrador. | Novo perfil de chefe vinculado ao setor. Triagem obrigatória para novas solicitações da recepção, hóspedes e Atendente IA. Prioridade crítica, categoria, setor, complexidade, prazo, status inicial e responsável obrigatório. Avisos internos para gestores e executores. |
| Permissões e auditoria | Regras fixas e histórico. | Permitir ou negar individualmente, com herança do perfil, gestão de contas, rótulos de categorias e status, SLA e notificações. A exclusão solicitada é implementada como arquivamento, preservando o histórico. |

## Dependências e limites

- O **Microsoft 365 Copilot** ficou pendente. A integração necessita de aplicativo registrado no Microsoft Entra, autenticação delegada com a conta Microsoft 365 e licença Copilot no tenant. As APIs externas configuráveis devem ser homologadas com as credenciais e os modelos da organização.
- O endpoint MCP é interno ao Rancho, protegido por sessão e CSRF. O uso por clientes MCP externos com OAuth ou credenciais próprias não faz parte deste pacote.
- O ditado exige um navegador com reconhecimento **local** e pacote de português compatível. Texto permanece disponível quando o navegador não oferece essa opção. O modelo recebe texto, enquanto fotos do chamado ficam como anexos internos.
- A importação lê texto em formatos atuais. PDFs digitalizados precisam de OCR prévio ou de texto incluído no cadastro. A busca é textual; o Ollama pode sintetizar os trechos encontrados. Dados encontrados em documentos e chamados não são enviados automaticamente aos provedores externos. Se um provedor externo for selecionado, o relato digitado na abertura pode ser enviado para produzir o rascunho.
- O recorte offline contém até 40 chamados atribuídos, até 20 eventos por chamado e até 30 procedimentos com texto disponível. Os arquivos originais e anexos antigos exigem conexão. A fila armazena anexos novos de até 5 MB por registro. A licença e a janela de até 72 horas da última verificação continuam valendo. Alterações de perfis, atribuições, prazos e encerramento exigem acesso ao servidor.
- A sincronização é retomada com o app aberto ou quando ele é reaberto. O encerramento completo do navegador não dispara envio em segundo plano.
- Notificações novas são exibidas no Rancho. Notificações de sistema, e-mail ou envio externo personalizado não foram adicionadas. O canal ntfy existente continua configurável.
- Os rótulos dos status podem ser ajustados. As transições permanecem no fluxo do Rancho, e o SLA informa o prazo em horas corridas. Os administradores existentes mantêm suas atribuições e a tela de permissões protege suas contas contra alterações delegadas.
- O responsável pela operação deve publicar os procedimentos específicos do hotel. O módulo busca essa documentação; o cadastro de hóspedes como módulo de gestão de hospedagem não é criado por esta atualização.

## Atualizar uma instalação existente

Faça backup do banco, do diretório `storage` e do `.env`. Copie os arquivos da pasta `hotel-manutencao` deste pacote sobre o projeto existente, preservando o ambiente e os dados locais. As dependências estão incluídas em `vendor`. Execute na raiz:

```powershell
php artisan optimize:clear
php artisan migrate --force
```

Se o terminal não reconhecer `php`, chame o executável completo do XAMPP. Preserve a `APP_KEY` e a licença ativa. Migrações adicionam campos e tabelas com valores iniciais compatíveis: chamados antigos mantêm seu status e atribuição, contas antigas continuam ativas e as regras individuais começam herdadas. Use **Cadastros → Funcionários** para indicar o setor e **Permissões** para configurar o perfil Chefe de setor.

Para instalação nova, use o guia `COMECE-AQUI.md` do instalador Windows.

## Roteiro de homologação

1. Entre na Recepção e abra com título e descrição. Confirme o aviso do chefe certo e a ausência do chamado na fila de executores antes da atribuição.
2. Como Chefe de setor, teste a seleção obrigatória de responsável e tente atribuir a alguém de outro setor. Confirme a distribuição e a notificação. Verifique as permissões com segundo executor.
3. Abra o Atendente IA, gere um rascunho, edite e confirme. Consulte o protocolo. Verifique que um executor só acessa chamados autorizados e que o encerramento exige aprovação pertinente.
4. Publique um procedimento e pesquise pelo texto no chat. Em **Indicadores e provedores**, teste as credenciais do modelo configurado.
5. No endereço HTTPS, entre no app, corte a conexão, recarregue e consulte o histórico. Guarde um novo chamado ou andamento com foto. Volte à rede e confira o protocolo, o anexo e a ausência de duplicidade.
