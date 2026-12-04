# Íris · Entrega de Certificados

Sistema web **mobile first** para localizar e controlar a entrega de certificados em eventos do **Senac Caxias**.

A equipe digita o **CPF** ou o **nome** do aluno, sem precisar digitar tudo nem apertar botão, e o sistema mostra na hora:

- a **mesa** onde está o certificado (🔵 Azul ou 🟠 Laranja)
- a **turma** do aluno
- um botão para **confirmar a entrega**

Um painel acompanha, em tempo real, quantos certificados já foram entregues e quantos faltam, no total, por mesa e por turma.

## Funcionalidades

- [ ] Login da equipe (admin e operador)
- [ ] Importação das listas de alunos por PDF/planilha
- [ ] Definição da mesa (cor) de cada turma
- [ ] Busca instantânea por CPF, matrícula ou nome (sem diferença de acentos e maiúsculas)
- [ ] Confirmação de entrega com registro de quem entregou e quando
- [ ] Desfazer entrega (com histórico)
- [ ] Painel de entregues / pendentes / percentual

## Tecnologias

- PHP 8.3 (MVC próprio, sem framework)
- MySQL 8.4
- Nginx
- Docker e Docker Compose

## Como rodar localmente

**Requisitos:** Docker e Docker Compose.

```bash
git clone git@github.com:pedroleandro/iris.git
cd iris

cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
```

Acesse: **http://localhost:8090**

### Banco de dados

| Item     | Valor                         |
|----------|-------------------------------|
| Host     | `localhost`                   |
| Porta    | `3307`                        |
| Banco    | `iris`                        |
| Usuário  | `iris`                        |
| Senha    | definida no `.env`            |

O arquivo `database/schema.sql` é executado automaticamente **apenas na primeira vez** que o container do banco é criado. Para recriar o banco do zero (apaga os dados locais):

```bash
docker compose down -v
docker compose up -d
```

### Comandos úteis

```bash
docker compose ps
docker compose logs -f app
docker compose exec app sh
docker compose exec db mysql -u iris -p iris
docker compose down
```

## Estrutura

```
app/
  Controllers/    controladores
  Core/           roteador, views e classes base
  helpers.php     funções auxiliares
config/           rotas e configurações
database/         esquema do banco
docker/           Dockerfile e configuração do Nginx
public/           ponto de entrada e arquivos estáticos
resources/views/  telas
storage/          logs, uploads e cache (fora do Git)
```

## Privacidade (LGPD)

- Os arquivos com dados dos alunos (PDFs e planilhas) **nunca** devem ser enviados ao repositório.
- Busca e entrega só funcionam com login da equipe.
- O CPF aparece mascarado na tela.
- Depois do evento, os CPFs devem ser apagados do banco.

## Padrão de commits

[Conventional Commits](https://www.conventionalcommits.org/pt-br/) em português, com o verbo no infinitivo:

```
feat(busca): implementar busca instantânea por nome
fix(entrega): corrigir contagem de percentual por mesa
chore(docker): atualizar imagem do mysql
```

## Autor

**Pedro Leandro** · [pedroleandro.com.br](https://pedroleandro.com.br)