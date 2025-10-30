# Exemplo de Integração PHP – Formulário com Webhook

Este projeto apresenta um modelo de integração entre formulários (como Elementor Forms) e bancos de dados locais e externos, desenvolvido em PHP puro.

## Estrutura Geral

1. Recebe dados via JSON ou POST.
2. Armazena em banco MySQL local.
3. Envia cópia dos dados para um banco externo (Firebase, Supabase etc.).

## Configuração Necessária

- PHP 7.4+
- MySQL 5.7+
- URL do banco externo (ex: Firebase Realtime Database)

## Personalização

- Configure as credenciais do banco nas variáveis `$host`, `$user`, `$pass`, `$dbname`.
- Altere os nomes dos campos em `$campos_esperados` conforme os “names” do seu formulário (Lembre tambem de alterar as fields em cada campo do formulario dentro do Elementor para ficar igual ao arquivo).
- Atualize a variável `$externo` com a URL do seu banco remoto.

## Licença

Uso livre para fins educacionais e integrações open source.
