const fs = require('node:fs');
const sql = fs.readFileSync('MM.sql', 'utf8');
const tables = ['usuarios','artistas','produtos','enderecos','favoritos','avaliacoes','carrinho','pedidos','itens_pedido','mensagens_suporte','respostas_suporte'];
const required = ['tamanho_selecionado','disponivel_retirada','cancelado','desconto','nome_produto','imagem_produto','assunto','usuario_id','status'];
const errors = [];
if (!/CREATE DATABASE IF NOT EXISTS magicmerch_db/i.test(sql)) errors.push('Missing database creation');
for (const table of tables) if (!new RegExp(`CREATE TABLE\\s+${table}\\s*\\(`,'i').test(sql)) errors.push(`Missing table ${table}`);
for (const field of required) if (!new RegExp(`\\b${field}\\b`,'i').test(sql)) errors.push(`Missing field or status ${field}`);
for (const table of tables) if (!new RegExp(`ALTER TABLE ${table} ENGINE=InnoDB`,'i').test(sql)) errors.push(`Missing InnoDB declaration for ${table}`);
if (!fs.existsSync('database/migrations/v2.sql') || !fs.existsSync('database/migrations/v3.sql')) errors.push('Missing existing-database migrations');
if (errors.length) { console.error(errors.join('\n')); process.exitCode = 1; }
else console.log('Static schema structure check passed. Import was not tested.');
