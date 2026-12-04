# Workonnect · Feira do TCC

O Workonnect é um marketplace de serviços digitais desenvolvido como projeto de TCC. A demonstração local usa PHP e MariaDB/XAMPP.

[Visite o site do Workonnect](https://workonnect.alwaysdata.net/).

## Abrir no computador da feira

1. Clone ou baixe este repositório e inicie o **MySQL** no painel do XAMPP.
2. Abra o PowerShell na pasta do projeto e rode `powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\iniciar-feira.ps1`. Mantenha o terminal aberto.
3. Abra [http://127.0.0.1:8787/](http://127.0.0.1:8787/). Para encerrar o servidor local, use `Ctrl+C` no terminal.

Na primeira execução, o script cria o banco **workonnect_feira_publica** com anúncios, perfis, conversas e contas fictícias. Nas próximas execuções, ele preserva os dados desse banco. Para um novo ensaio, use um nome novo com `-Banco workonnect_feira_publica_ensaio` no final do comando. Você também pode informar `-Porta 8788` ou `-Xampp D:\xampp`.

Se seu MySQL tiver uma configuração diferente, os parâmetros de conexão vêm das variáveis `WORKONNECT_DB_HOST`, `WORKONNECT_DB_PORT`, `WORKONNECT_DB_USER` e `WORKONNECT_DB_PASSWORD`.

## Roteiro de 3 minutos

Abra duas sessões independentes, como Edge e Brave ou uma janela comum e outra privada. Na demonstração local, entre nas duas contas fictícias com a senha **FeiraLocal#2026**.

| Papel | E-mail de demonstração |
| --- | --- |
| Cliente (Mariana) | `cliente.demo@workonnect.local` |
| Freelancer (Ana) | `ana.martins@demo.workonnect.local` |

1. Como Mariana, abra **Serviços** e busque por **identidade visual**. Mostre o anúncio da Ana, o preço e o prazo.
2. Entre na conversa pelo anúncio ou por **Pedidos**. Envie uma mensagem curta sobre o projeto.
3. Como Ana, abra a conversa com Mariana por **Pedidos**. Responda, clique em **Finalizar serviço** e confirme.
4. Volte à sessão de Mariana, atualize a conversa e abra **Realizar pagamento**. Escolha **Pix** e confirme a simulação.
5. Clique em **Avaliar este serviço**. Encerre mostrando o comentário publicado e o valor simulado no painel da Ana.

Use somente dados fictícios durante a apresentação. A recuperação por e-mail fica fora do roteiro porque depende de configuração de envio.

## Antes de sair para a feira

- Ensaie no computador que será usado, com a internet desligada. Use um banco de ensaio para deixar o pedido principal disponível no dia.
- Leve o ZIP em um pendrive. Ele contém os arquivos do site, os dados fictícios para reconstruir o banco e as pastas de uploads. Se adicionar capas ou fotos para a feira, inclua a pasta `assets/uploads` e exporte o banco da feira pelo phpMyAdmin para preservar esses dados novos.
- Leve também o banner e as capturas de tela do projeto. As imagens ajudam a apresentar os fluxos mesmo com o computador indisponível.
- A página **Sobre** usa uma descrição geral do projeto. A equipe pode acrescentar os nomes antes de entregar.

## Estrutura do projeto

- Os arquivos PHP na raiz recebem as requisições e renderizam as páginas.
- `includes/` reúne conexão, autenticação, cabeçalho e notificações.
- `assets/` reúne CSS, JavaScript e pastas de imagens enviadas.
- `database/workonnect.sql` instala a estrutura completa. Os scripts `dados_*.sql` populam o banco local de demonstração. Na hospedagem, importe a estrutura e configure as variáveis de conexão no servidor. Os demais SQL são migrações para instalações antigas.
