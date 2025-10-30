<?php
/**
 * ===========================================================
 * SCRIPT: webhook.php
 * AUTOR: [João Vitor Pinheiro dos Santos]
 * DESCRIÇÃO:
 *   Exemplo de Webhook PHP genérico para integração com formulários.
 *   Este código:
 *     - Recebe dados enviados via POST (como do Elementor Forms ou outra fonte)
 *     - Armazena as informações em um banco de dados local (MySQL)
 *     - Envia uma cópia dos dados para um banco de dados externo (ex: Firebase)
 * 
 *   Desenvolvido com fins educativos e de demonstração.
 * ===========================================================
 */

/**
 * Define o tipo de conteúdo da resposta como JSON.
 */
header('Content-Type: application/json');

/**
 * ===========================================================
 * 1. CONFIGURAÇÃO DO BANCO DE DADOS LOCAL
 * -----------------------------------------------------------
 * Substitua pelos dados reais do seu ambiente MySQL.
 * ===========================================================
 */
$host = "localhost";            // Endereço do servidor MySQL
$user = "usuario_exemplo";      // Nome de usuário do banco
$pass = "senha_exemplo";        // Senha do banco
$dbname = "nome_do_banco";      // Nome do banco de dados

/**
 * Estabelece a conexão com o banco de dados.
 */
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die(json_encode(["erro" => "Falha na conexão com o banco: " . $conn->connect_error]));
}

/**
 * Cria a tabela 'associados' caso ainda não exista.
 * Estrutura meramente ilustrativa — adapte conforme suas necessidades.
 */
$conn->query("
CREATE TABLE IF NOT EXISTS associados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome_completo VARCHAR(255),
    data_nascimento VARCHAR(20),
    filiacao VARCHAR(255),
    endereco VARCHAR(255),
    municipio VARCHAR(100),
    cep VARCHAR(20),
    telefone VARCHAR(30),
    email VARCHAR(100),
    naturalidade VARCHAR(50),
    profissao VARCHAR(100),
    valor VARCHAR(20),
    periodicidade VARCHAR(20),
    direito_voto VARCHAR(5),
    mensagem TEXT,
    termo TEXT
)
");

/**
 * ===========================================================
 * 2. RECEBIMENTO DOS DADOS DO FORMULÁRIO
 * -----------------------------------------------------------
 * O script suporta dois formatos:
 *   a) Dados via JSON (ex: integração direta por API)
 *   b) Dados via POST (ex: Elementor Forms)
 * ===========================================================
 */
$data = [];
$input = file_get_contents("php://input");
$json_data = json_decode($input, true);

if (!empty($json_data)) {
    $data = $json_data;
} elseif (!empty($_POST)) {
    $data = $_POST;
}

if (empty($data)) {
    die(json_encode(["erro" => "Nenhum dado recebido."]));
}

/**
 * ===========================================================
 * 3. TRATAMENTO E PADRONIZAÇÃO DOS DADOS
 * -----------------------------------------------------------
 * Os campos devem corresponder aos nomes configurados no formulário.
 * Caso o formulário seja do Elementor, utilize o formato:
 *   fields[nome_do_campo][value]
 * ===========================================================
 */

$dados_finais = [];
$campos_esperados = [
    "nome_completo", "data_nascimento", "filiacao", "endereco", "municipio",
    "cep", "telefone", "email", "naturalidade", "profissao", "valor",
    "periodicidade", "direito_voto", "mensagem", "termo"
];

// Caso o formulário venha em formato "Elementor"
if (isset($data['fields'])) {
    $fields = $data['fields'];
    foreach ($campos_esperados as $key) {
        $dados_finais[$key] = $fields[$key]['value'] ?? '';
    }
} else {
    // Caso simples: JSON ou POST comum
    foreach ($campos_esperados as $key) {
        $dados_finais[$key] = $data[$key] ?? '';
    }
}

/**
 * ===========================================================
 * 4. INSERÇÃO NO BANCO DE DADOS LOCAL
 * -----------------------------------------------------------
 * Salva os dados recebidos na tabela previamente criada.
 * ===========================================================
 */
$stmt = $conn->prepare("
    INSERT INTO associados (
        nome_completo, data_nascimento, filiacao, endereco, municipio, cep,
        telefone, email, naturalidade, profissao, valor, periodicidade,
        direito_voto, mensagem, termo
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "sssssssssssssss",
    $dados_finais["nome_completo"],
    $dados_finais["data_nascimento"],
    $dados_finais["filiacao"],
    $dados_finais["endereco"],
    $dados_finais["municipio"],
    $dados_finais["cep"],
    $dados_finais["telefone"],
    $dados_finais["email"],
    $dados_finais["naturalidade"],
    $dados_finais["profissao"],
    $dados_finais["valor"],
    $dados_finais["periodicidade"],
    $dados_finais["direito_voto"],
    $dados_finais["mensagem"],
    $dados_finais["termo"]
);

$local_ok = $stmt->execute();
$stmt->close();

/**
 * ===========================================================
 * 5. ENVIO PARA BANCO EXTERNO (Exemplo: Firebase)
 * -----------------------------------------------------------
 * A URL abaixo deve apontar para o endpoint de um banco externo.
 * Exemplo de uso com o Firebase Realtime Database.
 * ===========================================================
 */
$externo = "https://seu-projeto-exemplo.firebaseio.com/associados.json";

$options = [
    "http" => [
        "header" => "Content-Type: application/json",
        "method" => "POST",
        "content" => json_encode($dados_finais),
    ]
];

$context = stream_context_create($options);
$externo_ok = @file_get_contents($externo, false, $context) !== false;

/**
 * ===========================================================
 * 6. RETORNO JSON AO CLIENTE
 * -----------------------------------------------------------
 * Retorna o status da operação indicando sucesso local e externo.
 * ===========================================================
 */
echo json_encode([
    "status" => ($local_ok && $externo_ok ? "sucesso" : "parcial/erro"),
    "local_salvo" => $local_ok,
    "enviado_externo" => $externo_ok
]);

$conn->close();
?>
