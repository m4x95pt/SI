# ticketGo Inc.

Projeto da unidade curricular **Sistemas Informáticos**, da Licenciatura
em Design e Multimédia (LDM), do Departamento de Engenharia Informática
da Universidade de Coimbra.

## Objetivo

Desenvolver um site web dinâmico em **PHP**, com acesso a uma base de
dados **PostgreSQL**, que permita aos clientes reservar bilhetes para
concertos e aos administradores gerir concertos e respetivas reservas.

## Requisitos e ferramentas

-   Instalar uma distribuição de PHP e o editor PHPStorm.
-   Instalar o sistema de gestão de bases de dados PostgreSQL.
-   Utilizar a ferramenta [ONDA](https://onda.dei.uc.pt) para o diagrama
    Entidade-Relacionamento.
-   Material de apoio: slides das aulas 2--6.

## Funcionalidades

### Cliente

-   **Registo:** criar conta com nome, endereço de email e
    palavra-passe.
-   **Autenticação:** iniciar e terminar sessão. Após o login, o nome do
    cliente deve aparecer em todas as páginas.
-   **Consultar concertos:** listar os concertos disponíveis para
    reserva. Cada concerto deve incluir, pelo menos:
    -   Nome;
    -   Estilo musical (por exemplo, rock, jazz ou fado);
    -   Sala;
    -   Data e hora;
    -   Preço do bilhete normal;
    -   Preço do bilhete de estudante.
-   **Reservar bilhetes:** escolher um concerto e indicar o número de
    bilhetes normais e de estudante. O sistema calcula e guarda o valor
    total da reserva. A reserva só é aceite se existirem lugares
    disponíveis na sala.
-   **Consultar reservas:** listar reservas futuras e passadas.
-   **Cancelar reservas:** permitir o cancelamento de reservas de
    concertos futuros, libertando os lugares correspondentes.
-   **Pesquisar concertos:** disponibilizar pelo menos dois critérios de
    pesquisa, à escolha do grupo.

### Administrador

-   **Autenticação:** iniciar e terminar sessão. Após o login, o nome do
    administrador deve aparecer em todas as páginas.
-   Adicionar concertos.
-   Remover concertos.
-   Atualizar a informação dos concertos.
-   Listar as reservas dos seus concertos.

> **Nota:** os administradores e as salas dos concertos, incluindo as
> respetivas lotações, são inseridos manualmente na base de dados.

## Funcionalidades extra

As seguintes funcionalidades são propostas para cotação extra:

-   **Avaliações:** permitir que os clientes avaliem os concertos a que
    assistiram, com uma nota de 1 a 5. Só podem avaliar concertos já
    realizados para os quais tenham reservas não canceladas.
-   **Média das avaliações:** permitir que o administrador consulte a
    média das avaliações de cada um dos seus concertos.
-   **Estatísticas:** permitir que o administrador consulte estatísticas
    dos seus concertos, incluindo, pelo menos, a taxa de ocupação e a
    receita por concerto e por estilo musical. Os resultados devem ser
    ordenados segundo critérios adequados.

## Entregas

### Meta 1 --- 27 de outubro, às 23:59

Entregar os seguintes elementos num ficheiro ZIP:

-   Ficheiro JSON, gerado pelo ONDA, relativo ao diagrama
    Entidade-Relacionamento.
-   Relatório curto com:
    -   Plano geral do site a desenvolver (por exemplo, diagramas de
        navegação);
    -   Mockups da interface para as funcionalidades a implementar na
        Meta 2;
    -   Imagem do diagrama Entidade-Relacionamento e do respetivo
        diagrama físico (*simplified*);
    -   Tempo gasto por cada aluno desde o início do semestre,
        discriminado entre:
        -   Presenças nas aulas teóricas (T) e práticas-laboratoriais
            (PL), contabilizando todas as presenças;
        -   Trabalho fora das aulas.
    -   Um valor numérico com o total de horas de esforço de cada aluno
        até à meta, desde o início do ano;
    -   Distribuição planeada das tarefas de cada elemento do grupo para
        a Meta 2;
    -   Outros aspetos considerados relevantes pelo grupo.

**Exemplo de registo de esforço** (valores ilustrativos do enunciado):

-   Aluno 1: 24 h em aulas T e PL + 4 h fora das aulas = 28 h.
-   Aluno 2: 20 h em aulas T e PL + 6 h fora das aulas = 26 h.

### Meta 2 --- 11 de dezembro, às 23:59

Entregar num ficheiro ZIP:

-   Todo o código desenvolvido para o projeto (PHP, HTML, JavaScript,
    CSS, etc.).
-   Ficheiro JSON, gerado pelo ONDA, relativo ao diagrama
    Entidade-Relacionamento.
-   Relatório curto com:
    -   Organização final do site;
    -   Screenshots ilustrativos do aspeto geral do site;
    -   Imagem do diagrama Entidade-Relacionamento e do respetivo
        diagrama físico (*simplified*);
    -   Distribuição final das tarefas por cada elemento do grupo;
    -   Tempo gasto por cada aluno desde o início do ano, discriminado
        entre aulas T e PL (contabilizando todas as presenças) e
        trabalho fora das aulas;
    -   Um valor numérico com o total de horas de esforço de cada aluno
        até à meta;
    -   Outros aspetos considerados relevantes pelo grupo.

## Notas importantes

-   Os grupos são constituídos por **2 alunos**.
-   As defesas decorrem na última semana de aulas. A inscrição deve ser
    feita nos *slots* disponibilizados no InforEstudante alguns dias
    antes das defesas.
-   A avaliação incide sobretudo no **backend**. Por isso, o HTML e o
    CSS devem ser mantidos simples; o site não precisa de ser
    responsivo.
-   As aulas PL funcionam como aulas de apoio, para esclarecimento de
    dúvidas e orientação do desenho e desenvolvimento do projeto.
-   Podem ser consultados os apontamentos da unidade curricular, a
    bibliografia e a [documentação oficial de
    PHP](https://www.php.net/). O enunciado também sugere recursos como
    [W3Schools](https://www.w3schools.com/).
-   Para comunicar erros ou sugestões relativos à ferramenta ONDA,
    enviar email para `cnl@dei.uc.pt`, explicando o problema e anexando
    o ficheiro JSON do diagrama que originou o erro.

## Tecnologias

-   PHP
-   PostgreSQL
-   HTML
-   CSS
-   JavaScript
-   ONDA --- modelação do diagrama Entidade-Relacionamento

------------------------------------------------------------------------

*Projeto académico --- Sistemas Informáticos, LDM, Universidade de
Coimbra.*
