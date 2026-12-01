# Avisos de renovação do BargainCar

A Home mostra a opção de renovação nos últimos três dias de validade de anúncios disponíveis. Renovar acrescenta 30 dias ao vencimento original. Deixar expirar mantém a publicação no ar até o prazo atual.

## Banco

Dentro de `backend`, execute `php spark migrate` com uma conta que possa aplicar a alteração na tabela `anuncios`. Depois, volte a usar a conta normal da aplicação.

## Envio pelo Gmail

Ative a verificação em duas etapas na conta de envio e crie uma senha de app no Google. Configure os valores no `backend/.env` da máquina que executa a aplicação ou nas variáveis de ambiente da hospedagem. O exemplo usa a porta 587 com STARTTLS.

```ini
email.protocol = smtp
email.SMTPHost = smtp.gmail.com
email.SMTPPort = 587
email.SMTPCrypto = tls
email.SMTPUser = bargaincar3@gmail.com
email.SMTPPass = "SENHA_DE_APP_DO_GOOGLE"
email.fromEmail = bargaincar3@gmail.com
email.fromName = BargainCar
```

Substitua o texto `SENHA_DE_APP_DO_GOOGLE` pelo valor gerado pelo Google. O Git já ignora `backend/.env`. A URL base `app.baseURL` deve apontar para o endereço HTTPS público da aplicação na hospedagem, pois os botões do e-mail usam esse endereço. Ao abrir o link sem sessão, o usuário entra na conta e volta para confirmar a opção escolhida.

## Agendamento

O comando atualiza anúncios pendentes e expirados e envia avisos ainda pendentes. Execute a cada 15 minutos na mesma máquina que tem acesso ao banco e ao SMTP.

- **Linux ou hospedagem com cron**. Use `bargaincar-renovacoes.crontab` como modelo e ajuste os caminhos do PHP e de `backend`.
- **Windows**. Execute `AgendarRenovacoesBargainCar.ps1 -Backend "C:\caminho\BargainCar\backend"` no PowerShell. O script atualiza os estados sem enviar na instalação e registra a execução dos avisos a cada 15 minutos.
- **Execução manual**. Dentro de `backend`, use `php spark anuncios:processar-renovacoes`. Para atualizar só os estados, acrescente `--somente-status`.

O processo de renovação tem um agendamento próprio. O agendamento do CSV diário continua executando o comando de exportação.
