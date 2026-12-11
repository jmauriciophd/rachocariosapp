# Canário IA: piloto de consultas
A versão é somente para homologação. Ela não altera chamados e não substitui o Atendente IA. Mostra o botão nas páginas internas que usam o layout principal do Rancho, fora de janelas embutidas. O fluxo PWA offline existente não é modificado. Não há migração ou dependência nova.

## Ativar numa cópia de teste
No .env de homologação, configure `RANCHO_CANARIO_PILOT=true` e execute `php artisan config:clear`. A configuração vem desligada por padrão. Use a licença do complemento de IA via **Painel Master** e o modelo local já configurado nessa instalação para expor o campo de consulta. Essa ativação não exige que o Ollama responda: este piloto resolve as frases suportadas no Laravel sem enviar dados ao modelo.

Com o complemento desativado, o botão disponibiliza os atalhos manuais, sem a caixa de consulta. Para retirar o piloto por inteiro, defina `RANCHO_CANARIO_PILOT=false` e limpe o cache de configuração.

## Exercícios para revisão
- Na fila, abra o Canário, arraste o botão e troque de tela. A posição permanece no mesmo navegador para a mesma conta. Pressione Alt e uma seta para movê-lo pelo teclado.
- Digite `Como está o chamado 152?` (substitua pelo protocolo de teste) ou `Meus chamados em aberto` e abra um dos resultados.
- Compare `Chamados atrasados` com a fila. O Canário mostra até seis resultados. Consultas seguem as permissões, com executor restrito às próprias atribuições.
- Com permissão para relatórios, teste `Relatório deste mês`, `Relatório de novembro de 2026` e `Relatório dos chamados críticos`. Abra o relatório pelo link e confira o mesmo recorte. Os períodos são calculados pela data de abertura.
- Com um executor sem acesso a relatórios, confirme que a caixa de consulta não mostra números gerenciais.
- Simule perda de rede. No navegador, o botão indica perda de conexão e oferece o atalho **Chamados off-line**. No PWA instalado, a navegação offline segue o fluxo existente do Rancho. Ao reconectar, faça a consulta novamente.
- Digite `Feche o chamado 152`. Esta versão explica que só faz consultas; nenhum estado é alterado.

## Limites desta versão
O campo do widget entende as frases previstas acima. As pesquisas existentes não foram convertidas em consultas de IA. A conversa fica apenas na tela atual; posição do botão não contém dados dos chamados. Retornos ficam restritos a título, protocolo, status e indicadores simples, sem mandar dados ao Ollama. Quando não houver um comando reconhecido, a interface sugere o formato suportado em vez de inventar uma resposta. Não há acesso novo a cadastros, estoque, auditoria, hospedagem, anexos ou operações de escrita.
