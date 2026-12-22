# Avisos de novos pedidos (T3) — desenho

Aprovado em 2026-12-22.

## Objetivo
Avisar o cliente por email e/ou Telegram quando chega um pedido pelo Contato, para ele responder rápido sem depender de abrir o painel.

## Decisões do cliente
- Lista única de emails para todos os pedidos. O campo `forms.notification_email`, sem uso, sai.
- Notificações nativas do Laravel, em fila, com chamada HTTP simples à API do Telegram.

## Como funciona
- **Painel, tela Contato, seção "Avisos de novos pedidos":** lista de emails; liga/desliga, token e chat ID do Telegram; "Enviar teste" por canal, com o erro explicado em português.
- **Email:** tipo do pedido, respostas e botão para o painel. Reply-To é o email do visitante, se houver.
- **Telegram:** só nome, tipo do pedido, cidade e link. Telefone, email e respostas nunca vão (LGPD).
- **Entrega:** um registro e um job por destino (cada email e o chat). Canais independentes, até 5 tentativas em cerca de 1 hora. Falha não afeta o visitante nem o pedido guardado.
- **Detalhe da resposta:** situação de cada aviso (pendente, enviado, falhou) e ação de reenviar.
- **Token:** criptografado no banco, nunca devolvido à tela, fora do log de auditoria e das mensagens de erro (a URL da API contém o token).
- **Fila:** `queue:work --stop-when-empty` a cada minuto pelo agendador; no Docker, um serviço roda `schedule:work`.

## Fora do escopo
Email de confirmação ao visitante, avisos por formulário ou categoria, resumo diário, outros canais.

## Abordagens consideradas
1. **Notificações nativas + HTTP (escolhida):** sem dependência nova, testável com fakes.
2. Pacote de canal do Telegram: mais uma dependência para um único envio.
3. Envio durante o formulário: o visitante espera e uma falha externa vira erro para ele.

## Fica com quem implementa
Nomes, textos exatos e intervalos entre tentativas.
