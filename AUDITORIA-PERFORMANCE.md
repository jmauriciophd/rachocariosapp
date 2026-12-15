# Auditoria de desempenho do Rancho dos Canários

Base: `feature/complemento-ia-master`, commit `4ebc8d0`. Escopo: Laravel/Blade, aplicativo instalado (PWA), banco e entrega. A lista foi ditada por Maurício; itens repetidos foram consolidados. Esta auditoria não altera produção nem torna métricas de laboratório um compromisso de desempenho.

## As 31 recomendações

| Nº | Recomendada | Verificação e decisão |
|---:|---|---|
| 1 | Skeleton no lugar do spinner | Implementado no diálogo de detalhes. A espera mostra um skeleton e texto acessível; navegação normal permanece como fallback. |
| 2 | Imagens em WebP/AVIF | Login já usava WebP. A variação para celular passou de 136.448 para 53.854 bytes (60,5% menos nesse arquivo). Não alteramos o formato dos anexos recebidos. |
| 3 | Lazy loading de imagens | A foto do detalhe mantém `loading="lazy"` e ganhou decodificação assíncrona. Imagens críticas não são adiadas. |
| 4 | Atualização otimista | O registro offline já tem fila explícita; não mostrar “gravado” para uma alteração de chamado que o servidor ainda pode negar. |
| 5 | Evitar recálculo e renderização repetidos | Blade não tem ciclo SPA. A lista de alertas não é mais reconstruída ao receber a mesma resposta; a busca offline reaproveita os elementos das listas. |
| 6 | Virtualizar listas longas | A fila apresenta 20 por página e a cópia offline é limitada. Virtualização fica condicionada a lista realmente longa; para o histórico, medir e preferir paginação se necessário. |
| 7 | JavaScript por página | Há arquivos por tela, mais uma camada comum. O JavaScript do diálogo deixou de carregar em telas operacionais sem os links de detalhe. |
| 8 | Renderização no servidor ou no build | Blade gera o HTML no servidor. Não há justificativa para mudar de arquitetura. |
| 9 | Adiar scripts de terceiros | A política padrão usa recursos próprios; não introduzir rastreadores ou terceiros por desempenho. |
| 10 | Fontes locais e poucos pesos | Fontes de sistema, sem download obrigatório de fontes para o fluxo principal. |
| 11 | Cache estático | Service Worker prepara recursos estáticos para o offline; versão incrementada para incluir os arquivos atualizados. Validar cache HTTP no Apache/XAMPP. Não cachear HTML, API ou anexos privados publicamente. |
| 12 | Debounce nas buscas | Aplicada espera de 120 ms nas sugestões e na busca local offline para evitar refazer o filtro a cada tecla. A busca online só consulta ao enviar, sem chamada de rede por digitação. |
| 13 | Eliminar requisições duplicadas | O monitor já impede verificações concorrentes. A busca online agora evita envio repetido do formulário durante a navegação e reabilita o envio ao voltar. Não muda o fluxo de gravação. |
| 14 | Paginar resultados | Fila com 20 itens, conhecimento com 12, relatório web com 8. O histórico de um chamado ainda pode crescer. O PDF agora limita o processamento a 300 chamados e oferece CSV integral quando permitido, sem truncar. |
| 15 | Timeout em serviços externos | Ollama: verificação 1 s para conexão e 3 s total; resposta 3 s para conexão e 60 s total. ntfy: 2 s de conexão e 5 s total por envio. |
| 16 | Paralelizar serviços independentes | Não evidenciado como padrão. O lote de avisos é serial; medir atraso e respeitar limites do provedor antes de introduzir concorrência. |
| 17 | Streaming de resposta da IA | Não implementado: requisições Ollama usam `stream: false`. Separar texto progressivo de rascunhos estruturados e da confirmação de escrita, caso haja demanda. |
| 18 | Fila para tarefas demoradas | Envio de avisos já tem registros persistidos drenados por comando agendável. PDF e IA ainda são síncronos. Um worker adicional exige instalação, tentativas controladas e monitoramento; não habilitado. |
| 19 | Brotli ou Gzip | Não demonstrado pelo repositório. Validar `Content-Encoding` no Apache/XAMPP, começando em CSS/JS estáticos; não mudar compressão de respostas privadas por padrão. |
| 20 | Consultas N+1 | A fila carrega responsável e setor em lote; a etiqueta de status agora reutiliza um mapa por página em vez de consultar cache por linha. Não é uma garantia sobre todas as telas. |
| 21 | Índices | Há índices básicos de chaves/status/datas. O filtro de abertura usa limites de data sem função sobre a coluna, para permitir uso do índice. No laboratório, atrasados fez leitura integral e a fila atribuída usou índice de responsável mais ordenação. Índices compostos exigem medição com dados representativos. |
| 22 | Selecionar só as colunas necessárias | Relatório web já usa projeção. Fila e exportação CSV passaram a selecionar apenas os campos exibidos e as chaves necessárias às relações. |
| 23 | Pool de conexões | Não demonstrado. No XAMPP local, medir conexões e latência antes de adicionar um serviço ou persistência de conexões. |
| 24 | Cache Redis | A configuração de exemplo usa arquivos e regras operacionais já têm cache. Não habilitar Redis só para marcar a lista, nem colocar dados privados em cache sem escopo e invalidação. |
| 25 | Servidor perto do banco | A instalação local prevê banco perto do Laravel. Confirmar no Windows do Rancho, sem transferir dados para fora da rede. |
| 26 | CDN para estáticos | Não necessária à operação local/offline. Não externalizar anexos, QR privados ou dependências do PWA. |
| 27 | Balancear carga entre instâncias | Não foi demonstrada necessidade para a carga ensaiada. Exigiria coordenação de sessões, cache e armazenamento para só então testar. |
| 28 | Remover dependências não usadas | Não desinstalado às cegas. Auditoria de segurança do Composer não comprova desuso; verificar referências e medir antes de remover. |
| 29 | Rastreio de lentidão / OpenTelemetry | Logs locais não equivalem a tracing distribuído. Primeiro medir rotas lentas, sem enviar dados de hóspedes ou chamados a serviços de telemetria. |
| 30 | Medir usuários reais | Teste sintético não mede experiência real. Definir métricas e retenção sem dados de identificação antes de instalar instrumentação. |
| 31 | Testar em celular e rede lenta | Chromium emulado (390 × 844) validou login leve, busca, skeleton com atraso simulado de 1 s e abertura/consulta offline. Samsung e Windows/XAMPP físicos ainda pendentes. |

## Evidência e próximos testes

- **Exportação PDF em volume**: em MariaDB isolado e PHP com 128 MiB, o relatório com 2.400 chamados retornou HTTP 500 três vezes por falta de memória no Dompdf. A correção pesquisa no máximo 301 chamados antes do render. Até 300, gera PDF; acima, devolve aviso e mantém filtros, com CSV integral apenas para quem tem permissão. No reteste, 300 chamados produziram PDF válido (HTTP 200); 301 e 2.400 receberam aviso (HTTP 422). Os CSVs vinculados trouxeram exatamente 301 e 2.400 registros. Sem filtros, o CSV alternativo mantém os mesmos 30 dias do PDF; um chamado com 60 dias ficou de fora no caso de controle.

- **Teste de regressão da fila e do CSV**: servidor PHP local, banco SQLite descartável e 24 chamados fictícios. Verificados login com perfis gestor e técnico, paginação, preservação de data/prioridade/status/setor/responsável e dos indicadores de atraso, importância e ocupação, isolamento da fila do técnico e todos os 24 registros no CSV do gestor. O SQLite foi escolhido para a regressão funcional, não para aferir capacidade.
- **Regressão integrada do modo offline**: com o MariaDB realmente desligado e a rede do navegador emulada ainda ativa, o app entrou no modo offline. Preservou o formulário em edição e sincronizou um único andamento com identificação do aparelho após a volta do banco. Os códigos de permissão, sessão e limite de requisições não mudaram.
- **Carga histórica**: em `a81ac1a`, 24 sessões simultâneas, 2.592 respostas HTTP 200 e 320 gravações verificadas, usando MariaDB sintético e servidor PHP local. No nível de 24 usuários, p95 de 657 ms (leitura) e 574 ms (misto). Não comparar isso a tempos do Samsung ou a resultados de uma revisão ainda não medida.
- **Homologação no Rancho**: em cópia isolada, repetir navegação, fila e sincronização no Samsung com HTTPS e Wi-Fi. Medir página inicial e detalhe com rede normal e lenta, cache frio e aquecido. No Apache, verificar `Content-Encoding` e validação de cache somente para arquivos estáticos. Em MariaDB, medir p95, taxa de erro, consultas por tela e planos de execução com volume representativo; definir uma meta antes de adicionar Redis, pool, CDN ou mais servidores.
