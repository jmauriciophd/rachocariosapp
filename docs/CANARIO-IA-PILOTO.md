# Canário IA: piloto de consultas
A versão é somente para homologação. Ela não altera chamados e não substitui o Atendente IA. Mostra o botão nas páginas internas que usam o layout principal do Rancho, fora de janelas embutidas. O fluxo PWA offline existente não é modificado. Não há migração ou dependência nova.

## Ativar numa cópia de teste
No .env de homologação, configure `RANCHO_CANARIO_PILOT=true` e execute `php artisan config:clear`. A configuração vem desligada por padrão. Use a licença do complemento de IA via **Painel Master** e o modelo local já configurado nessa instalação para expor o campo de consulta. Essa ativação não exige que o Ollama responda: este piloto resolve as frases suportadas no Laravel sem enviar dados ao modelo.

Com o complemento desativado, o botão disponibiliza os atalhos manuais, sem a caixa de consulta. Para retirar o piloto por inteiro, defina `RANCHO_CANARIO_PILOT=false` e limpe o cache de configuração.

## Mascote animado
O Canário usa a paleta verde, creme e dourada do Rancho. Ele dá um piado visual curto ao abrir o painel e ao receber uma resposta. Ative **Som desligado** para ouvir um canto sintético curto; o microfone nunca é usado. O som volta desligado quando a página é recarregada. A opção de movimento reduzido do dispositivo remove o movimento sem afetar a consulta. Com o complemento desativado, o painel fica no modo manual, sem canto.

## Pesquisas integradas
O Canário usa o mesmo campo em Visão geral, Chamados, Relatórios, Base de conhecimento e funcionários. Com ele habilitado, a seta ou Enter encaminha o texto para o Canário. **Pesquisa padrão** mantém a tela e os filtros antigos. Filtros avançados, atalhos e exportações continuam separados. A pesquisa de pasta em Backup continua nativa e pode abrir o Canário pelo botão secundário.

A tela em que você está organiza a ordem dos grupos; não amplia permissões nem exclui outras áreas autorizadas. Se a pergunta mencionar uma área (“funcionário Ana”, “procedimento eletricidade”, “hospedagem Suíte 25”), ela vem primeiro. Os links levam às telas autorizadas para conferir os resultados.

| Área | Resposta disponível |
| --- | --- |
| Chamados e relatórios | Protocolo, fila, atrasos, filtros por período e totais autorizados |
| Base de conhecimento | Títulos encontrados. Rascunhos só para quem gerencia a base |
| Cadastros | Funcionários, locais, setores e tipos conforme o perfil. Sem telefone, e-mail ou senha no resultado |
| Hospedagem | Cadastro de locais e suítes, sem reservas, check-in ou ocupação |
| Auditoria | “Auditoria do chamado 152” para gestores autorizados; “Auditoria recente” só para Master, com ação e data, sem dados internos nem eventos de backup |
| Estoque | O sistema explica que não localizou um módulo de estoque para consultar |
| Backup | Link para a tela autorizada; não lê, baixa ou restaura cópias |

## Exercícios para revisão
- Na fila, abra o Canário, arraste o botão e troque de tela. A posição permanece no mesmo navegador para a mesma conta. Pressione Alt e uma seta para movê-lo pelo teclado.
- Digite `Como está o chamado 152?` (substitua pelo protocolo de teste) ou `Meus chamados em aberto` e abra um dos resultados.
- Compare `Chamados atrasados` com a fila. O Canário mostra até seis resultados. Consultas seguem as permissões, com executor restrito às próprias atribuições.
- Com permissão para relatórios, teste `Relatório deste mês`, `Relatório de novembro de 2026` e `Relatório dos chamados críticos`. Abra o relatório pelo link e confira o mesmo recorte. Os períodos são calculados pela data de abertura.
- Com um executor sem acesso a relatórios, confirme que a caixa de consulta não mostra números gerenciais.
- Simule perda de rede. No navegador, o botão indica perda de conexão e oferece o atalho **Chamados off-line**. No PWA instalado, a navegação offline segue o fluxo existente do Rancho. Ao reconectar, faça a consulta novamente.
- Digite `Feche o chamado 152`. Esta versão explica que só faz consultas; nenhum estado é alterado.

## Limites desta versão
Não é pesquisa aberta sobre qualquer informação. O Laravel reconhece consultas de leitura e faz a busca nos módulos cadastrados, sem enviar o termo nem resultados ao Ollama. O Canário não muda registros e não substitui o Atendente IA, a pesquisa padrão, os filtros ou as exportações. A conversa fica apenas na tela atual; o navegador só guarda a posição do botão. O modo offline existente continua separado.
