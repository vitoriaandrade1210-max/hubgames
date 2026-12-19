<?php
/*
|--------------------------------------------------------------------------
| HUB GAME - JOGO EDUCATIVO v3
| PHP 7.4+ | Arquivos: index.php, usuarios.json, progresso.json (ambos com [])
|--------------------------------------------------------------------------
*/
session_start();
error_reporting(0);
date_default_timezone_set('America/Sao_Paulo');

define('USERS_FILE', __DIR__ . '/usuarios.json');
define('PROGRESS_FILE', __DIR__ . '/progresso.json');
define('QPER', 40);          // perguntas por tema
define('PTS_Q', 20);         // máximo por pergunta

$ADMIN_USER = 'admin';
$ADMIN_PASS = 'HubGame@2026'; // TROQUE (e deixe usuarios.json = [] para recriar)

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
function csrfOk() { return hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? ''); }

/* ------------------------- PERSONAGENS (SVG) ------------------------- */
$avatars = [
    'mago'=>'Mago','cavaleiro'=>'Cavaleiro','ninja'=>'Ninja','capuz'=>'Encapuzado',
    'fazendeiro'=>'Fazendeiro','sabio'=>'Sábio','elefante'=>'Elefante','astronauta'=>'Astronauta'
];

function charSvg($k) {
    $eyes = '<rect x="14" y="23" width="3" height="4" rx="1.5" fill="#2b1d3a"/><rect x="23" y="23" width="3" height="4" rx="1.5" fill="#2b1d3a"/>';
    $face = '<rect x="9" y="16" width="22" height="16" rx="7" fill="#f6c7a3"/>' . $eyes;
    $d = [
    'mago' => ['#7b3fb5','#4a2a78',
        '<rect x="32" y="16" width="3" height="28" fill="#8a5a2b"/><circle cx="33.5" cy="14" r="3.5" fill="#e63946"/>',
        $face.'<polygon points="9,19 20,1 31,19" fill="#7b3fb5"/><rect x="5" y="17" width="30" height="4.5" rx="2" fill="#7b3fb5"/><rect x="10" y="15" width="20" height="3" fill="#f4c542"/>'],
    'cavaleiro' => ['#4a6d8c','#2f4a63','',
        '<path d="M20 12q-8-12-15-6q8 0 10 6z" fill="#d62839"/><rect x="8" y="12" width="24" height="20" rx="8" fill="#8da2b5"/><rect x="11" y="21" width="18" height="3.5" rx="1.5" fill="#243447"/><rect x="19" y="24" width="2" height="6" fill="#243447"/><circle cx="8" cy="37" r="5.5" fill="#e98a2b" stroke="#7a4a14" stroke-width="1.5"/>'],
    'ninja' => ['#d94632','#8f2c20','',
        '<rect x="7" y="12" width="26" height="20" rx="9" fill="#9b2f8f"/><rect x="11" y="19" width="18" height="10" rx="4" fill="#e5483c"/><rect x="14" y="22" width="3.5" height="4" rx="1.7" fill="#fff"/><rect x="22.5" y="22" width="3.5" height="4" rx="1.7" fill="#fff"/><circle cx="8" cy="15" r="3" fill="#fff"/>'],
    'capuz' => ['#2f4f86','#1f3358','',
        '<rect x="7" y="11" width="26" height="22" rx="10" fill="#3f7fc2"/><rect x="12" y="18" width="16" height="12" rx="5" fill="#f6c7a3"/><rect x="15" y="22" width="3" height="4" rx="1.5" fill="#2b1d3a"/><rect x="22" y="22" width="3" height="4" rx="1.5" fill="#2b1d3a"/>'],
    'fazendeiro' => ['#f4c542','#2d4fa8',
        '<rect x="0" y="15" width="8" height="2" fill="#8a8a96"/><rect x="0" y="8" width="2" height="8" fill="#8a8a96"/><rect x="3" y="8" width="2" height="8" fill="#8a8a96"/><rect x="6" y="8" width="2" height="8" fill="#8a8a96"/><rect x="3" y="16" width="2" height="29" fill="#8a8a96"/>',
        '<rect x="13" y="33" width="14" height="10" rx="3" fill="#3b6fd6"/>'.$face.'<ellipse cx="20" cy="17" rx="17" ry="3.5" fill="#8a5a2b"/><rect x="12" y="8" width="16" height="10" rx="5" fill="#8a5a2b"/>'],
    'sabio' => ['#b5651d','#6b3d12','',
        $face.'<path d="M10 27q10 6 20 0v6q-10 8-20 0z" fill="#f2f2f2"/><rect x="9" y="9" width="22" height="9" rx="4" fill="#c8905a"/><rect x="7" y="16" width="26" height="3" rx="1.5" fill="#c8905a"/>'],
    'elefante' => ['#6f7fa8','#4a577a',
        '<rect x="33" y="8" width="2" height="38" fill="#8a5a2b"/>',
        '<circle cx="6" cy="24" r="6" fill="#b5bdd0"/><circle cx="34" cy="24" r="6" fill="#b5bdd0"/><rect x="9" y="14" width="22" height="18" rx="8" fill="#9aa4b8"/><rect x="17" y="26" width="6" height="12" rx="3" fill="#9aa4b8"/>'.$eyes.'<rect x="9" y="12" width="22" height="5" rx="2.5" fill="#f4c542"/>'],
    'astronauta' => ['#7a52b8','#4f3380',
        '<rect x="28" y="29" width="9" height="13" rx="3" fill="#8a8fa6"/>',
        '<circle cx="20" cy="22" r="12" fill="#f4f7fb"/><rect x="11" y="16" width="18" height="12" rx="6" fill="#3ec6d6"/><rect x="14" y="18" width="5" height="3" rx="1.5" fill="#bff3f8"/>'],
    ];
    if (!isset($d[$k])) return '';
    list($b,$l,$back,$head) = $d[$k];
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-2 0 44 48">'.$back
        .'<rect x="12" y="40" width="6" height="6" rx="2" fill="'.$l.'"/><rect x="22" y="40" width="6" height="6" rx="2" fill="'.$l.'"/>'
        .'<rect x="11" y="30" width="18" height="13" rx="4" fill="'.$b.'"/>'.$head.'</svg>';
}

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function av($k, $cls = 'av') { $s = charSvg($k); return '<span class="'.$cls.'">'.($s !== '' ? $s : h($k)).'</span>'; }
$AV_JS = []; foreach ($avatars as $k => $n) $AV_JS[$k] = charSvg($k);

/* ------------------------------ ÁREAS ------------------------------ */
$areas = [
    'tecnologia' => ['name'=>'Tecnologia','icon'=>'💻','color'=>'#55d6c2','description'=>'Explore o universo digital'],
    'gerais'     => ['name'=>'Conhecimentos Gerais','icon'=>'🌎','color'=>'#f4bd65','description'=>'Descubra o mundo ao seu redor'],
    'matematica' => ['name'=>'Matemática','icon'=>'🧮','color'=>'#a78bfa','description'=>'Desafie seu raciocínio'],
    'saude'      => ['name'=>'Saúde e Bem-estar','icon'=>'🧠','color'=>'#f28eae','description'=>'Conhecimento para viver melhor'],
];
$TOTALQ = QPER * count($areas);
$MAXAREA = QPER * PTS_Q;
$MAXTOTAL = $MAXAREA * count($areas);

$typeNames = [
    'quiz'=>'Quiz','vf'=>'Verdadeiro ou falso','img'=>'Adivinhe a imagem','pick'=>'Escolha a figura',
    'arena'=>'Arena: caminhe até a resposta','match'=>'Ligue os conceitos','order'=>'Coloque em ordem',
    'bubble'=>'Estoura-bolha','sort'=>'Classificação relâmpago','num'=>'Cálculo rápido','word'=>'Desembaralhe'
];

function tlimit($t) { return in_array($t, ['match','order','sort','word']) ? 60 : 25; }

function levelInfo($s) {
    $t = ['Novato','Curioso','Explorador','Estrategista','Mestre','Sábio','Lenda','Grão-mestre'];
    $lv = min(8, intdiv($s, 400) + 1);
    $into = ($lv >= 8) ? 400 : ($s % 400);
    return [$lv, $t[$lv - 1], $into, 400];
}

/* --------------------------- BANCO DE QUESTÕES ---------------------------
 t: quiz | vf | img | pick | arena | bubble | match | order | sort | num | word
 o: opções. match = pares [conceito, definição]; order = itens na ordem CORRETA;
    sort = [rótuloA, rótuloB, [[item, 0|1], ...]]; num = [valor, tolerância, unidade];
    word = [PALAVRA]. a: índice da resposta correta (tipos de escolha).
 v: emoji/visual (img)  |  u: URL de imagem real (img) - se falhar, mostra o emoji.
*/
function Q($t,$l,$q,$o,$a,$e,$v='',$u='') { return ['t'=>$t,'l'=>$l,'q'=>$q,'o'=>$o,'a'=>$a,'e'=>$e,'v'=>$v,'u'=>$u]; }
function tri($pts) { return '<svg viewBox="0 0 100 90" width="92" height="82"><polygon points="'.$pts.'" fill="#62ead1" stroke="#0d2529" stroke-width="3"/></svg>'; }
function cm($f) { return 'https://commons.wikimedia.org/wiki/Special:FilePath/'.$f.'?width=700'; }

$questions = [

'tecnologia' => [
 Q('quiz','Médio','Qual tecnologia permite que computadores aprendam padrões a partir de dados, sem serem programados com regras explícitas para cada caso?',['Computação em nuvem','Machine Learning','HTML','Firewall'],1,'Machine Learning é uma área da inteligência artificial que identifica padrões e aprende com dados.'),
 Q('bubble','Médio','Qual serviço traduz nomes de domínio (como exemplo.com.br) em endereços IP?',['DNS','DHCP','FTP','SMTP'],0,'O DNS (Domain Name System) converte nomes amigáveis em endereços IP.'),
 Q('sort','Difícil','Classifique cada afirmação como verdadeira ou falsa:',['Verdadeiro','Falso',[['Um firewall pode bloquear conexões não autorizadas',0],['O modo anônimo do navegador esconde sua atividade do provedor de internet',1],['A memória RAM perde o conteúdo quando o computador é desligado',0],['Todo arquivo .exe recebido de um amigo por e-mail é seguro',1]]],null,'O modo anônimo apenas não grava histórico local; o provedor ainda enxerga o tráfego. E arquivos executáveis podem estar infectados mesmo vindo de conhecidos.'),
 Q('quiz','Médio','Qual é a principal função de um sistema operacional?',['Criar sites automaticamente','Gerenciar recursos de hardware e software','Proteger exclusivamente contra vírus','Aumentar a velocidade da internet'],1,'O sistema operacional administra memória, processador, arquivos e dispositivos.'),
 Q('match','Médio','Ligue cada conceito à sua definição:',[['RAM','Memória volátil usada durante a execução'],['SSD','Armazenamento permanente sem partes móveis'],['CPU','Unidade que executa as instruções'],['Firewall','Filtra o tráfego de rede']],null,'RAM é volátil; SSD armazena dados; a CPU processa instruções; o firewall controla o tráfego.'),
 Q('quiz','Difícil','Em bancos de dados relacionais, para que serve uma chave primária?',['Criptografar todos os registros','Identificar unicamente cada registro','Criar cópias de segurança','Ordenar automaticamente as tabelas'],1,'A chave primária identifica exclusivamente cada linha de uma tabela.'),
 Q('img','Médio','Qual modelo de entrega de serviços de TI esta imagem representa?',['Computação em nuvem','Realidade aumentada','Blockchain','Edge computing local'],0,'Cloud Computing entrega recursos computacionais (servidores, armazenamento) sob demanda pela internet.','☁️🖥️💾'),
 Q('quiz','Difícil','Qual propriedade do modelo ACID garante que uma transação seja executada completamente ou não seja executada?',['Consistência','Isolamento','Atomicidade','Durabilidade'],2,'Atomicidade: a transação é integralmente concluída ou integralmente desfeita.'),
 Q('arena','Médio','Uma empresa recebe milhares de solicitações repetitivas e padronizadas. Qual solução é mais adequada?',['Automação de processos','Aumentar o número de planilhas manuais','Desativar o banco de dados','Substituir a rede local'],0,'A automação reduz atividades manuais repetitivas e aumenta a eficiência.'),
 Q('quiz','Médio','Qual comando SQL é utilizado para recuperar dados de uma tabela?',['INSERT','SELECT','UPDATE','CREATE'],1,'SELECT consulta e retorna dados de uma ou mais tabelas.'),
 Q('sort','Médio','Separe as práticas que protegem das que colocam seus dados em risco:',['Boa prática','Risco',[['Usar autenticação em dois fatores',0],['Reutilizar a mesma senha em vários sites',1],['Atualizar o sistema regularmente',0],['Clicar em links de remetentes desconhecidos',1],['Fazer backups periódicos',0],['Compartilhar senha com colegas',1]]],null,'Senhas únicas, 2FA, atualizações e backups reduzem riscos; reutilizar senhas e clicar em links suspeitos aumentam.'),
 Q('quiz','Difícil','Qual é a finalidade principal de uma API?',['Aumentar a resolução de imagens','Permitir a comunicação entre sistemas','Substituir o sistema operacional','Armazenar arquivos físicos'],1,'APIs definem formas de comunicação e integração entre aplicações.'),
 Q('order','Médio','Coloque as etapas do desenvolvimento de software na ordem lógica:',['Levantamento de requisitos','Projeto (design)','Implementação','Testes','Implantação'],null,'Requisitos → projeto → implementação → testes → implantação.'),
 Q('arena','Difícil','Uma aplicação precisa continuar disponível mesmo quando um servidor falha. Qual estratégia contribui diretamente?',['Redundância de servidores','Excluir os backups','Concentrar tudo em um servidor','Desativar o monitoramento'],0,'A redundância permite que outros recursos assumam quando um componente falha.'),
 Q('quiz','Difícil','Para que o algoritmo de busca binária funcione corretamente, a lista precisa estar:',['Ordenada','Vazia','Com elementos duplicados','Criptografada'],0,'A busca binária divide o intervalo ao meio e depende de a lista estar ordenada.'),
 Q('word','Médio','Técnica que embaralha dados para que somente quem possui a chave consiga lê-los:',['CRIPTOGRAFIA'],null,'A criptografia protege a confidencialidade da informação.'),
 Q('quiz','Médio','A LGPD (Lei 13.709/2018) tem como objetivo principal:',['Proteger direitos de liberdade e privacidade no tratamento de dados pessoais','Regular o preço dos planos de internet','Criar um imposto sobre o comércio digital','Proibir o uso de redes sociais por empresas'],0,'A Lei Geral de Proteção de Dados regula o tratamento de dados pessoais, inclusive nos meios digitais.'),
 Q('num','Difícil','Quantos valores distintos podem ser representados com 8 bits?',[256,0,'valores'],null,'Com n bits há 2ⁿ combinações: 2⁸ = 256.'),
 Q('quiz','Médio','Em uma planilha, qual função soma apenas os valores que atendem a um critério?',['SOMASE','PROCV','SE','CONT.VALORES'],0,'SOMASE soma células que satisfazem uma condição; PROCV busca valores; CONT.VALORES conta células preenchidas.'),
 Q('bubble','Médio','Qual protocolo é usado para o ENVIO de mensagens de e-mail entre servidores?',['SMTP','IMAP','HTTP','SSH'],0,'SMTP envia e-mails; IMAP e POP3 são usados para receber/acessar.'),
 Q('quiz','Difícil','Qual é a principal diferença entre um vírus e um worm?',['O worm se propaga sozinho pela rede, sem precisar de um arquivo hospedeiro','O vírus nunca danifica arquivos','O worm só infecta celulares','Não há diferença'],0,'Worms se replicam automaticamente pela rede; vírus dependem de um programa ou arquivo hospedeiro.'),
 Q('match','Médio','Ligue a sigla à sua função:',[['SQL','Consulta e manipulação de bancos de dados'],['HTML','Estrutura de páginas web'],['CSS','Aparência visual das páginas'],['JSON','Formato leve de troca de dados']],null,'Cada tecnologia atua em uma camada: dados, estrutura, estilo e troca de informações.'),
 Q('quiz','Médio','Em Linux, qual comando exibe o diretório de trabalho atual?',['cd','pwd','ls','mkdir'],1,'pwd (print working directory) mostra o caminho atual.'),
 Q('sort','Médio','Classifique cada item como hardware ou software:',['Hardware','Software',[['Placa-mãe',0],['Navegador de internet',1],['Memória RAM',0],['Sistema operacional',1],['Teclado',0],['Planilha eletrônica',1]]],null,'Hardware é a parte física; software é o conjunto de programas.'),
 Q('quiz','Médio','Um modelo capaz de criar textos e imagens novos a partir de comandos do usuário é um exemplo de:',['IA generativa','Firewall','Compilador','Protocolo de rede'],0,'IA generativa produz conteúdo novo (texto, imagem, áudio) a partir de padrões aprendidos.'),
 Q('num','Difícil','Um arquivo de 2 GB é baixado a 8 MB/s. Em quantos segundos termina? (considere 1 GB = 1000 MB)',[250,0,'segundos'],null,'2000 MB ÷ 8 MB/s = 250 s.'),
 Q('quiz','Difícil','O endereço IPv4 é composto por quantos bits?',['16','32','64','128'],1,'IPv4 usa 32 bits (cerca de 4,3 bilhões de endereços); IPv6 usa 128.'),
 Q('img','Médio','As mídias mostradas são exemplos de qual categoria de armazenamento?',['Armazenamento secundário (não volátil)','Memória cache','Memória RAM','Registradores da CPU'],0,'Discos, CDs e fitas guardam dados de forma persistente: armazenamento secundário.','💾📀📼'),
 Q('quiz','Médio','Os chamados "3 Vs" do Big Data são:',['Volume, Variedade e Velocidade','Vírus, Vulnerabilidade e Validação','Vídeo, Voz e Vetor','Valor, Verso e Vinculação'],0,'Big Data envolve grandes volumes, variedade de formatos e velocidade de geração.'),
 Q('order','Médio','Coloque as unidades de armazenamento em ordem crescente:',['Kilobyte (KB)','Megabyte (MB)','Gigabyte (GB)','Terabyte (TB)','Petabyte (PB)'],null,'KB < MB < GB < TB < PB.'),
 Q('bubble','Difícil','Qual estrutura de dados segue o princípio FIFO (primeiro a entrar, primeiro a sair)?',['Pilha','Fila','Árvore','Grafo'],1,'Fila: o primeiro elemento inserido é o primeiro a ser removido. Pilha segue LIFO.'),
 Q('sort','Difícil','Verdadeiro ou falso?',['Verdadeiro','Falso',[['Phishing é uma fraude baseada em engenharia social',0],['Backup guardado no mesmo disco do original protege contra falha do disco',1],['HTTPS criptografa a comunicação entre navegador e servidor',0],['Um site com cadeado (HTTPS) é sempre idôneo',1]]],null,'HTTPS protege a transmissão, mas não garante a idoneidade do site; e backup no mesmo disco se perde junto.'),
 Q('quiz','Médio','Em programação, uma estrutura de repetição (laço) serve para:',['Executar um bloco de instruções várias vezes enquanto uma condição for atendida','Armazenar dados permanentemente','Conectar o computador à internet','Criptografar variáveis'],0,'Laços como for e while repetem instruções conforme uma condição.'),
 Q('word','Médio','Sequência finita de passos lógicos para resolver um problema:',['ALGORITMO'],null,'Algoritmos descrevem etapas ordenadas para solucionar problemas.'),
 Q('quiz','Difícil','No pensamento computacional, a "decomposição" consiste em:',['Dividir um problema complexo em partes menores e mais simples','Apagar dados desnecessários','Compactar arquivos','Converter código em binário'],0,'Decomposição é um dos pilares do pensamento computacional, junto com padrões, abstração e algoritmos.'),
 Q('arena','Difícil','Uma senha foi vazada. Qual medida impede o acesso do invasor mesmo conhecendo a senha?',['Autenticação multifator','Senha mais curta','Desativar o antivírus','Usar a mesma senha em outro site'],0,'A autenticação multifator exige um segundo fator além da senha.'),
 Q('quiz','Difícil','A característica central de um blockchain é:',['Registro encadeado e distribuído, difícil de alterar','Armazenamento em um único servidor','Compactação de imagens','Substituição de bancos relacionais'],0,'Blocos encadeados por hash, replicados em vários nós, tornam alterações retroativas muito difíceis.'),
 Q('num','Difícil','Em uma planilha, A1=10, A2=20, A3=30 e A4=40. Qual o resultado de =SOMA(A1:A3)/2+A4 ?',[70,0,''],null,'SOMA(A1:A3)=60; 60/2=30; 30+40=70.'),
 Q('quiz','Médio','Qual dispositivo encaminha pacotes entre redes diferentes?',['Roteador','Hub','Teclado','Placa de vídeo'],0,'O roteador interliga redes e decide o melhor caminho para os pacotes.'),
 Q('quiz','Difícil','Qual protocolo permite acesso remoto seguro (criptografado) a um servidor?',['SSH','Telnet','FTP','HTTP'],0,'SSH criptografa a conexão; Telnet e FTP tradicionais trafegam dados em texto puro.'),
],

'gerais' => [
 Q('quiz','Médio','Qual documento internacional estabeleceu princípios fundamentais dos direitos humanos após a Segunda Guerra Mundial?',['Tratado de Versalhes','Declaração Universal dos Direitos Humanos','Carta de Kyoto','Tratado de Roma'],1,'A Declaração Universal dos Direitos Humanos foi proclamada pela ONU em 1948.'),
 Q('img','Médio','Qual é o nome desta obra do Renascimento italiano?',['Mona Lisa','A Última Ceia','A Criação de Adão','O Nascimento de Vênus'],0,'A Mona Lisa (La Gioconda) foi pintada por Leonardo da Vinci no início do século XVI.','🖼️👩',cm('Mona_Lisa,_by_Leonardo_da_Vinci,_from_C2RMF_retouched.jpg')),
 Q('quiz','Médio','Qual é a principal função do Banco Central do Brasil?',['Elaborar leis trabalhistas','Executar a política monetária e regular o sistema financeiro','Administrar municípios','Controlar o Poder Judiciário'],1,'O Banco Central atua na estabilidade monetária e na supervisão do sistema financeiro.'),
 Q('sort','Difícil','Verdadeiro ou falso?',['Verdadeiro','Falso',[['A ONU foi criada em 1945',0],['A sede principal da ONU fica em Genebra',1],['O Brasil é o maior país da América do Sul em território',0],['A Constituição de 1988 instituiu pela primeira vez o voto feminino',1]]],null,'A ONU nasceu em 1945, com sede em Nova York. O voto feminino foi instituído em 1932.'),
 Q('quiz','Difícil','O conceito de sustentabilidade envolve principalmente:',['Crescimento econômico sem limites','Equilíbrio entre as dimensões ambiental, social e econômica','Preservação exclusiva de áreas urbanas','Redução de toda atividade industrial'],1,'Sustentabilidade concilia desenvolvimento econômico, justiça social e proteção ambiental.'),
 Q('match','Médio','Ligue a instituição à sua atribuição:',[['IBGE','Censo e estatísticas oficiais'],['Banco Central','Política monetária'],['STF','Guarda da Constituição'],['TCU','Fiscaliza as contas públicas']],null,'IBGE: estatísticas; BC: moeda e juros; STF: guarda da Constituição; TCU: controle externo das contas.'),
 Q('quiz','Difícil','Qual foi uma das principais consequências da Revolução Industrial iniciada na Inglaterra?',['Fim imediato do comércio internacional','Expansão da produção mecanizada e urbanização','Extinção do trabalho assalariado','Retorno ao sistema feudal'],1,'A industrialização transformou a produção, o trabalho e a organização das cidades.'),
 Q('arena','Médio','Caminhe até o bioma brasileiro com vegetação adaptada à escassez de água:',['Mata Atlântica','Pampa','Caatinga','Pantanal'],2,'A Caatinga tem espécies adaptadas ao clima semiárido.'),
 Q('quiz','Médio','Uma notícia traz um dado estatístico sem citar a fonte. Qual é a atitude mais adequada?',['Compartilhar imediatamente','Verificar a fonte e buscar confirmação independente','Considerar o dado verdadeiro','Ignorar qualquer informação relacionada'],1,'Checar fontes e buscar confirmação independente são práticas de pensamento crítico.'),
 Q('quiz','Difícil','O princípio da eficiência foi expressamente incluído no artigo 37 da Constituição pela:',['Emenda Constitucional 19/1998','Emenda Constitucional 45/2004','Constituição de 1967','Lei de Responsabilidade Fiscal'],0,'A EC 19/1998 incluiu a eficiência entre os princípios da administração pública.'),
 Q('order','Médio','Ordene cronologicamente, do mais antigo ao mais recente:',['Queda de Constantinopla (1453)','Chegada dos portugueses ao Brasil (1500)','Independência dos EUA (1776)','Revolução Francesa (1789)'],null,'1453 → 1500 → 1776 → 1789.'),
 Q('quiz','Médio','Qual é a principal função da separação dos três poderes?',['Concentrar decisões no Executivo','Distribuir funções estatais e estabelecer mecanismos de controle','Eliminar o Poder Judiciário','Substituir o Legislativo por órgãos privados'],1,'A separação distribui funções e cria controles recíprocos (freios e contrapesos).'),
 Q('quiz','Difícil','O que caracteriza o fenômeno da inflação?',['Redução generalizada dos preços','Aumento generalizado e persistente dos preços','Aumento exclusivo dos salários','Queda da produção agrícola'],1,'Inflação é o aumento generalizado e persistente do nível de preços.'),
 Q('bubble','Médio','Qual bioma ocupa a maior área do território brasileiro?',['Cerrado','Amazônia','Mata Atlântica','Pampa'],1,'A Amazônia ocupa cerca de metade do território nacional.'),
 Q('quiz','Difícil','O conceito moderno de cidadania envolve:',['Apenas o direito de votar','Direitos civis, políticos e sociais','Somente deveres perante o Estado','Exclusivamente direitos econômicos'],1,'A cidadania abrange direitos civis, políticos e sociais, além de deveres.'),
 Q('quiz','Médio','A CLT, criada em 1943 no governo Vargas, tinha como objetivo:',['Consolidar as normas trabalhistas existentes','Instituir o voto secreto','Criar o sistema de saúde público','Regular o mercado de ações'],0,'A Consolidação das Leis do Trabalho reuniu e organizou a legislação trabalhista.'),
 Q('sort','Médio','Classifique cada item como Executivo ou Legislativo:',['Executivo','Legislativo',[['Sancionar leis',0],['Elaborar leis',1],['Presidente da República',0],['Senado Federal',1],['Câmara dos Deputados',1],['Ministros de Estado',0]]],null,'O Legislativo elabora as leis (Câmara e Senado); o Executivo administra e sanciona.'),
 Q('quiz','Difícil','Uma consequência típica da globalização é:',['Redução do fluxo de informações','Intensificação do fluxo de capitais, informações e mercadorias','Fim das desigualdades regionais','Isolamento econômico dos países'],1,'A globalização aprofunda a integração econômica, cultural e tecnológica entre países.'),
 Q('num','Difícil','Em que ano foi promulgada a atual Constituição brasileira, a "Constituição Cidadã"?',[1988,0,''],null,'A Constituição Federal foi promulgada em 5 de outubro de 1988.'),
 Q('quiz','Difícil','O Protocolo de Quioto (1997) tinha como objetivo:',['Reduzir as emissões de gases de efeito estufa','Regular o comércio de petróleo','Proibir testes nucleares','Criar a Organização Mundial do Comércio'],0,'Quioto estabeleceu metas de redução de emissões de gases de efeito estufa para países industrializados.'),
 Q('quiz','Médio','A Guerra Fria foi marcada principalmente pela disputa entre:',['EUA (capitalismo) e URSS (socialismo)','França e Alemanha','Japão e China','Reino Unido e Espanha'],0,'Dois blocos ideológicos disputaram influência política, militar e tecnológica sem confronto direto generalizado.'),
 Q('word','Médio','Regime político em que o poder emana do povo:',['DEMOCRACIA'],null,'Na democracia, o poder é exercido pelo povo, direta ou por representantes.'),
 Q('bubble','Médio','O Tratado de Tordesilhas (1494) dividiu as terras descobertas e por descobrir entre:',['Portugal e Espanha','Inglaterra e França','Holanda e Portugal','Espanha e Itália'],0,'O tratado dividiu o mundo extraeuropeu entre as coroas ibéricas.'),
 Q('quiz','Difícil','A Lei do Ventre Livre (1871) estabeleceu que:',['Os filhos de mulheres escravizadas nascidos a partir da lei seriam livres','Todos os escravizados idosos seriam libertados','O tráfico de africanos estava proibido','A escravidão estava abolida'],0,'Foi um passo gradual rumo à abolição, concluída com a Lei Áurea em 1888.'),
 Q('quiz','Difícil','O êxodo rural brasileiro intensificou-se no século XX principalmente por:',['Mecanização do campo e industrialização urbana','Proibição da agricultura','Fim das cidades','Expansão do extrativismo vegetal'],0,'A modernização agrícola dispensou mão de obra, enquanto as cidades industriais atraíam trabalhadores.'),
 Q('match','Difícil','Ligue o movimento histórico à sua ideia central:',[['Iluminismo','Razão e crítica ao absolutismo'],['Renascimento','Humanismo e valorização da ciência'],['Revolução Francesa','Liberdade, igualdade e fraternidade'],['Revolução Russa (1917)','Fim do czarismo e início do regime soviético']],null,'Cada movimento transformou a política, a cultura ou a economia de sua época.'),
 Q('img','Difícil','Este mausoléu foi construído no século XVII por ordem de um imperador mogol. Qual é ele?',['Taj Mahal','Alhambra','Angkor Wat','Petra'],0,'O Taj Mahal, em Agra (Índia), foi erguido por Shah Jahan em memória da esposa Mumtaz Mahal.','🕌🇮🇳',cm('Taj_Mahal_(Edited).jpeg')),
 Q('quiz','Difícil','O habeas corpus é um instrumento que protege:',['A liberdade de locomoção','O direito de propriedade','O acesso a informações públicas','O direito de greve'],0,'Habeas corpus é concedido quando há ameaça ou violação ao direito de ir e vir.'),
 Q('quiz','Médio','O Cerrado é chamado de "berço das águas" porque:',['Abriga nascentes de importantes bacias hidrográficas','Possui o maior volume de chuvas do país','É cortado pelo Equador','Tem o maior rio do mundo'],0,'No Cerrado nascem rios que alimentam bacias como a do São Francisco e a do Paraná.'),
 Q('num','Médio','Quantos senadores representam cada estado e o Distrito Federal no Senado Federal?',[3,0,''],null,'Cada unidade da federação elege 3 senadores, com mandato de 8 anos.'),
 Q('order','Difícil','Ordene do mais antigo ao mais recente:',['Proclamação da República (1889)','Revolução de 1930','Golpe militar (1964)','Constituição Cidadã (1988)'],null,'1889 → 1930 → 1964 → 1988.'),
 Q('quiz','Difícil','Segundo o art. 1º da Constituição, NÃO é fundamento da República:',['Soberania','Cidadania','Pluralismo político','Monarquia constitucional'],3,'Os fundamentos são soberania, cidadania, dignidade da pessoa humana, valores sociais do trabalho e livre iniciativa, e pluralismo político.'),
 Q('arena','Médio','Qual fonte responde pela maior parcela da geração de eletricidade no Brasil?',['Termelétrica a carvão','Hidrelétrica','Nuclear','Solar'],1,'A matriz elétrica brasileira é historicamente baseada em usinas hidrelétricas.'),
 Q('quiz','Difícil','O Ato Institucional nº 5 (AI-5), de 1968, caracterizou-se por:',['Endurecer o regime militar, suspendendo garantias constitucionais','Restabelecer eleições diretas','Criar o Plano Real','Instituir o voto feminino'],0,'O AI-5 ampliou poderes do regime, permitindo cassações, censura e suspensão do habeas corpus em certos casos.'),
 Q('sort','Difícil','Classifique cada direito como civil ou social:',['Civil','Social',[['Liberdade de expressão',0],['Educação',1],['Direito de propriedade',0],['Saúde',1],['Previdência social',1],['Direito de ir e vir',0]]],null,'Direitos civis protegem liberdades individuais; direitos sociais garantem condições mínimas de vida.'),
 Q('quiz','Difícil','O fenômeno El Niño caracteriza-se por:',['Aquecimento anormal das águas do Pacífico equatorial, alterando o clima global','Resfriamento das águas do Atlântico Norte','Aumento da camada de ozônio','Erupções vulcânicas simultâneas'],0,'O El Niño altera padrões de chuva e temperatura, com efeitos como secas e enchentes em várias regiões.'),
 Q('quiz','Difícil','Para Adorno e Horkheimer, a "indústria cultural" refere-se a:',['Produção padronizada de bens culturais voltada ao consumo de massa','Artesanato tradicional','Museus públicos','Educação formal'],0,'Eles criticam a transformação da cultura em mercadoria padronizada.'),
 Q('bubble','Difícil','O "Leviatã", obra clássica da filosofia política, foi escrito por:',['Hobbes','Rousseau','Kant','Marx'],0,'Thomas Hobbes defendeu um Estado forte para garantir a ordem, a partir de um contrato social.'),
 Q('quiz','Médio','O Mercosul foi criado originalmente por:',['Brasil, Argentina, Paraguai e Uruguai','Brasil, Chile, Peru e Bolívia','Brasil, Venezuela, Colômbia e Equador','Argentina, Chile, Uruguai e Paraguai'],0,'O Tratado de Assunção (1991) criou o bloco com esses quatro países.'),
 Q('sort','Difícil','Sobre o Brasil, verdadeiro ou falso?',['Verdadeiro','Falso',[['O Brasil faz fronteira com o Chile',1],['O Brasil é banhado pelo Oceano Atlântico',0],['A linha do Equador atravessa o território brasileiro',0],['O Pantanal é o maior bioma do país',1]]],null,'O Brasil não faz fronteira com Chile nem com Equador; o maior bioma é a Amazônia.'),
],

'matematica' => [
 Q('quiz','Médio','Um produto de R$ 200 recebe desconto de 20% e, depois, acréscimo de 20% sobre o novo valor. Qual o preço final?',['R$ 200','R$ 192','R$ 196','R$ 180'],1,'200 × 0,8 = 160; 160 × 1,2 = R$ 192.'),
 Q('num','Difícil','Resolva: 2(x − 3) + 5 = 3x − 4. Qual o valor de x?',[3,0,''],null,'2x − 6 + 5 = 3x − 4 → 2x − 1 = 3x − 4 → x = 3.'),
 Q('quiz','Médio','Qual é a soma dos ângulos internos de um octógono convexo?',['720°','900°','1080°','1260°'],2,'S = (n − 2) × 180° = 6 × 180° = 1080°.'),
 Q('quiz','Médio','Em uma PA com primeiro termo 5 e razão 3, qual é o 20º termo?',['57','60','62','65'],2,'a₂₀ = 5 + 19 × 3 = 62.'),
 Q('arena','Médio','Observe a sequência 2, 6, 18, 54... Caminhe até o próximo termo:',['108','162','216','72'],1,'É uma PG de razão 3: 54 × 3 = 162.'),
 Q('quiz','Difícil','R$ 1.000 são aplicados a 10% ao ano, a juros compostos. Qual o montante após 2 anos?',['R$ 1.200','R$ 1.210','R$ 1.100','R$ 1.220'],1,'1000 × 1,1² = R$ 1.210.'),
 Q('pick','Médio','Qual figura representa um triângulo retângulo (aquele em que vale o teorema de Pitágoras)?',[tri('50,8 92,80 8,80'),tri('50,8 78,82 22,82'),tri('18,78 88,84 42,12'),tri('14,12 14,80 84,80')],3,'O triângulo retângulo possui um ângulo de 90°; nele, a² = b² + c².'),
 Q('quiz','Difícil','Ao lançar dois dados, qual a probabilidade de a soma ser 7?',['1/6','1/12','1/9','7/36'],0,'Há 6 combinações (1+6, 2+5, 3+4 e inversas) em 36: 6/36 = 1/6.'),
 Q('num','Difícil','A média de cinco números é 18. Retirando um deles, a média dos quatro restantes passa a ser 16. Qual número foi retirado?',[26,0,''],null,'Soma inicial 90; soma final 64; 90 − 64 = 26.'),
 Q('match','Médio','Ligue a medida estatística ao seu significado:',[['Média','Soma dos valores dividida pela quantidade'],['Mediana','Valor central dos dados ordenados'],['Moda','Valor que mais se repete'],['Amplitude','Maior valor menos o menor valor']],null,'Média, mediana, moda e amplitude são medidas básicas de estatística descritiva.'),
 Q('quiz','Difícil','O valor máximo da função f(x) = −x² + 6x − 5 é:',['3','4','5','6'],1,'Δ = 36 − 20 = 16; yᵥ = −Δ/(4a) = −16/(−4) = 4.'),
 Q('quiz','Médio','Uma população passou de 20.000 para 25.000 habitantes. Qual foi o crescimento percentual?',['20%','25%','30%','35%'],1,'5.000 ÷ 20.000 = 25%.'),
 Q('num','Médio','Se 2^(x+1) = 64, qual é o valor de x?',[5,0,''],null,'64 = 2⁶, logo x + 1 = 6 e x = 5.'),
 Q('sort','Médio','Classifique cada número como primo ou composto:',['Primo','Composto',[['17',0],['21',1],['29',0],['33',1],['37',0],['51',1]]],null,'21 = 3×7, 33 = 3×11 e 51 = 3×17 são compostos; 17, 29 e 37 são primos.'),
 Q('quiz','Médio','Quatro operários constroem um muro em 12 dias. Com 6 operários, nas mesmas condições, quantos dias levarão?',['6','8','9','18'],1,'Grandezas inversamente proporcionais: 4 × 12 = 6 × x → x = 8.'),
 Q('quiz','Médio','Considerando π ≈ 3, a área de um círculo de raio 5 é:',['75','30','25','150'],0,'A = π r² = 3 × 25 = 75.'),
 Q('quiz','Médio','Uma caixa d água cúbica tem 2 m de aresta. Quantos litros ela comporta? (1 m³ = 1000 L)',['2.000','4.000','8.000','80.000'],2,'V = 2³ = 8 m³ = 8.000 L.'),
 Q('order','Difícil','Ordene em ordem crescente:',['1/4','1/3','2/5','1/2','3/4'],null,'0,25 < 0,333 < 0,4 < 0,5 < 0,75.'),
 Q('quiz','Difícil','Se a proposição "p → q" é verdadeira e q é falsa, então:',['p é falsa','p é verdadeira','p pode ser verdadeira ou falsa','Nada se pode afirmar'],0,'Se p fosse verdadeira, q teria de ser verdadeira. Logo p é falsa.'),
 Q('num','Difícil','Quantos anagramas tem a palavra AMORA?',[60,0,''],null,'5! = 120, dividido por 2! (letra A repetida) = 60.'),
 Q('quiz','Difícil','Um carro faz 120 km a 60 km/h e volta pelo mesmo caminho a 40 km/h. Qual a velocidade média no percurso total?',['50 km/h','48 km/h','45 km/h','52 km/h'],1,'Distância 240 km; tempo 2 h + 3 h = 5 h; 240 ÷ 5 = 48 km/h.'),
 Q('quiz','Médio','Em um mapa na escala 1:500.000, 4 cm representam quantos quilômetros?',['2 km','20 km','200 km','5 km'],1,'4 × 500.000 = 2.000.000 cm = 20 km.'),
 Q('bubble','Médio','Qual o valor de √81 + 3³ ?',['30','36','45','54'],1,'9 + 27 = 36.'),
 Q('quiz','Médio','Uma escada de 5 m apoiada em uma parede tem a base a 3 m dela. Que altura da parede ela alcança?',['3 m','4 m','5 m','6 m'],1,'Pitágoras: h² = 25 − 9 = 16, logo h = 4 m.'),
 Q('quiz','Difícil','Quantas comissões distintas de 3 pessoas podem ser formadas a partir de 6 pessoas?',['18','20','24','120'],1,'C(6,3) = 6!/(3!·3!) = 20.'),
 Q('num','Médio','Se x/3 + x/6 = 9, qual é o valor de x?',[18,0,''],null,'x/3 + x/6 = x/2 = 9, então x = 18.'),
 Q('quiz','Médio','Qual é a mediana dos valores 3, 9, 4, 12, 7 e 5?',['5','6','7','6,5'],1,'Ordenados: 3, 4, 5, 7, 9, 12. A mediana é (5 + 7)/2 = 6.'),
 Q('sort','Difícil','Verdadeiro ou falso?',['Verdadeiro','Falso',[['Todo número primo maior que 2 é ímpar',0],['√2 é um número racional',1],['0,333... é igual a 1/3',0],['A soma dos ângulos internos de um triângulo é 360°',1]]],null,'√2 é irracional; a soma dos ângulos de um triângulo é 180°.'),
 Q('quiz','Difícil','R$ 1.000 aplicados a juros simples de 2% ao mês durante 5 meses geram um montante de:',['R$ 1.050','R$ 1.100','R$ 1.120','R$ 1.200'],1,'J = 1000 × 0,02 × 5 = 100; montante = R$ 1.100.'),
 Q('quiz','Médio','Uma tinta é feita misturando as cores A e B na proporção 2:3. Para fazer 20 litros, quantos litros de B são necessários?',['8','10','12','15'],2,'B = 3/5 de 20 = 12 litros.'),
 Q('arena','Difícil','Na equação x² − 5x + 6 = 0, a soma das raízes é:',['5','6','−5','1'],0,'Pela relação de Girard, soma = −b/a = 5 (raízes 2 e 3).'),
 Q('quiz','Difícil','Qual a probabilidade de uma moeda honesta dar cara três vezes seguidas?',['12,5%','25%','33%','6,25%'],0,'(1/2)³ = 1/8 = 12,5%.'),
 Q('num','Difícil','Uma torneira enche um tanque em 6 horas e outra em 3 horas. Abertas juntas, em quantas horas enchem o tanque?',[2,0,'horas'],null,'Taxas: 1/6 + 1/3 = 1/2 do tanque por hora → 2 horas.'),
 Q('quiz','Difícil','A soma infinita dos termos da PG 1, 1/2, 1/4, 1/8, ... é:',['1,5','2','3','Infinita'],1,'S = a₁/(1 − q) = 1/(1 − 1/2) = 2.'),
 Q('match','Médio','Ligue a figura à fórmula:',[['Área do retângulo','base × altura'],['Área do triângulo','(base × altura) ÷ 2'],['Área do círculo','π × r²'],['Volume do cubo','aresta³']],null,'Fórmulas fundamentais de geometria plana e espacial.'),
 Q('quiz','Difícil','Um preço sobe 10% em janeiro e mais 10% em fevereiro. O aumento total é de:',['20%','21%','22%','19%'],1,'1,1 × 1,1 = 1,21, ou seja, 21%.'),
 Q('quiz','Médio','Um carro faz 12 km por litro. Para viajar 300 km, com combustível a R$ 6,00 o litro, o gasto será de:',['R$ 120','R$ 150','R$ 180','R$ 200'],1,'300 ÷ 12 = 25 L; 25 × 6 = R$ 150.'),
 Q('bubble','Difícil','Qual o valor de log₁₀ 1000?',['2','3','10','100'],1,'10³ = 1000, logo log₁₀ 1000 = 3.'),
 Q('quiz','Médio','O valor de sen 30° é:',['1/2','√3/2','√2/2','1'],0,'sen 30° = 1/2.'),
 Q('order','Difícil','Ordene em ordem crescente:',['−3','−1/2','0,25','√2','2,1'],null,'−3 < −0,5 < 0,25 < 1,41 < 2,1.'),
],

'saude' => [
 Q('quiz','Médio','Qual é a função principal dos glóbulos vermelhos (hemácias)?',['Produzir hormônios','Transportar oxigênio','Combater exclusivamente bactérias','Produzir insulina'],1,'As hemácias transportam oxigênio por meio da hemoglobina.'),
 Q('img','Médio','Qual processo fisiológico ocorre nos alvéolos do órgão mostrado?',['Hematose (troca de gases)','Filtração do sangue','Produção de bile','Digestão de proteínas'],0,'Nos alvéolos pulmonares o oxigênio passa para o sangue e o gás carbônico é eliminado.','🫁'),
 Q('sort','Difícil','Verdadeiro ou falso?',['Verdadeiro','Falso',[['Antibióticos combatem infecções virais como a gripe',1],['Vacinas estimulam a memória imunológica',0],['O uso incorreto de antibióticos favorece bactérias resistentes',0],['O diabetes tipo 2 é causado exclusivamente por vírus',1]]],null,'Antibióticos atuam em bactérias; o diabetes tipo 2 está ligado a fatores metabólicos e genéticos.'),
 Q('quiz','Médio','Qual vitamina é produzida pelo organismo com a participação da exposição da pele à luz solar?',['Vitamina A','Vitamina C','Vitamina D','Vitamina B12'],2,'A radiação UVB participa da síntese de vitamina D na pele.'),
 Q('quiz','Difícil','Qual estrutura celular é responsável pela produção de grande parte do ATP da célula?',['Ribossomo','Mitocôndria','Lisossomo','Complexo de Golgi'],1,'As mitocôndrias produzem ATP na respiração celular.'),
 Q('arena','Médio','Para melhorar a qualidade do sono, caminhe até o hábito mais adequado:',['Cafeína imediatamente antes de dormir','Manter horários regulares de sono','Telas com brilho máximo na cama','Dormir em ambiente muito iluminado'],1,'Horários regulares ajudam a manter o ritmo circadiano.'),
 Q('match','Médio','Ligue a substância à sua função:',[['Insulina','Regula a glicose no sangue'],['Hemoglobina','Transporta oxigênio'],['Adrenalina','Prepara o corpo para luta ou fuga'],['Melatonina','Regula o ciclo sono-vigília']],null,'Hormônios e proteínas têm funções específicas no equilíbrio do organismo.'),
 Q('quiz','Difícil','A insulina é produzida pelo pâncreas. Sua principal função é:',['Elevar a pressão arterial','Auxiliar na regulação da glicose no sangue','Transportar oxigênio','Estimular a produção de bile'],1,'A insulina favorece a captação de glicose pelas células.'),
 Q('quiz','Difícil','Qual alternativa representa uma característica das vacinas?',['Eliminam qualquer doença imediatamente','Estimulam o sistema imunológico a desenvolver proteção','Substituem todos os medicamentos','Atuam somente contra bactérias'],1,'Vacinas estimulam resposta imunológica e geram memória imunológica.'),
 Q('quiz','Médio','Os princípios doutrinários do SUS são:',['Universalidade, integralidade e equidade','Privatização, seletividade e lucro','Pagamento direto, exclusividade e hierarquia','Gratuidade somente para idosos'],0,'O SUS garante acesso universal, atendimento integral e equidade na assistência.'),
 Q('quiz','Difícil','Qual é o papel principal dos rins?',['Produzir enzimas digestivas','Filtrar o sangue e regular líquidos e eletrólitos','Transportar oxigênio','Controlar movimentos musculares'],1,'Os rins filtram o sangue, eliminam resíduos e mantêm o equilíbrio interno.'),
 Q('order','Médio','Coloque na ordem o caminho do ar até as trocas gasosas:',['Narinas','Faringe','Laringe','Traqueia','Brônquios','Alvéolos'],null,'O ar passa por narinas, faringe, laringe, traqueia, brônquios e chega aos alvéolos.'),
 Q('quiz','Difícil','Qual processo move água por uma membrana semipermeável em direção ao meio com maior concentração de solutos?',['Difusão facilitada','Osmose','Fagocitose','Transcrição'],1,'Osmose é o movimento de água por membrana semipermeável conforme a concentração de solutos.'),
 Q('sort','Difícil','Classifique cada doença conforme o agente causador:',['Bacteriana','Viral',[['Tuberculose',0],['Gripe',1],['Cólera',0],['Dengue',1],['Sarampo',1],['Leptospirose',0]]],null,'Tuberculose, cólera e leptospirose são bacterianas; gripe, dengue e sarampo são virais.'),
 Q('quiz','Difícil','Os linfócitos T atuam principalmente:',['Coordenando e executando respostas imunes celulares','Transportando oxigênio','Produzindo insulina','Armazenando gordura'],0,'Os linfócitos T auxiliam outras células imunes e destroem células infectadas.'),
 Q('num','Difícil','Um adulto com 70 kg e 1,75 m tem IMC aproximado de: (IMC = peso ÷ altura²; arredonde para 1 casa decimal)',[22.9,0.2,''],null,'1,75² = 3,0625; 70 ÷ 3,0625 ≈ 22,9, faixa de peso normal.'),
 Q('quiz','Médio','Segundo a OMS, qual faixa de IMC é considerada peso normal em adultos?',['Entre 15 e 18','Entre 18,5 e 24,9','Entre 25 e 29,9','Acima de 30'],1,'18,5 a 24,9 kg/m² é a faixa de peso adequado.'),
 Q('bubble','Médio','Qual nutriente é essencial para a construção e o reparo de tecidos?',['Proteínas','Fibras','Água','Vitamina C'],0,'As proteínas fornecem aminoácidos para a síntese e a renovação de tecidos.'),
 Q('quiz','Difícil','A hipertensão arterial é caracterizada por:',['Pressão arterial persistentemente elevada (a partir de 140/90 mmHg)','Frequência cardíaca abaixo de 60 bpm','Aumento da glicose','Baixa produção de hemácias'],0,'Pressão persistente acima de 140/90 mmHg é um dos critérios de hipertensão.'),
 Q('word','Difícil','Proteína presente nas hemácias que transporta oxigênio:',['HEMOGLOBINA'],null,'A hemoglobina contém ferro e se liga ao oxigênio.'),
 Q('quiz','Difícil','Os nucleotídeos do DNA contêm:',['Desoxirribose, fosfato e base nitrogenada','Ribose, fosfato e aminoácido','Glicose e lipídio','Apenas fosfato e proteína'],0,'O DNA tem açúcar desoxirribose, grupo fosfato e uma base (A, T, C ou G).'),
 Q('quiz','Difícil','No cruzamento Aa × Aa, qual a probabilidade de nascer um descendente aa?',['0%','25%','50%','75%'],1,'Genótipos possíveis: AA, Aa, Aa e aa. A chance de aa é 1/4 = 25%.'),
 Q('quiz','Médio','O saneamento básico reduz a ocorrência de doenças principalmente porque:',['Evita a contaminação da água e do ambiente por esgoto e lixo','Aumenta a temperatura da água','Substitui a vacinação','Elimina todos os vírus'],0,'Água tratada e esgoto adequado reduzem doenças como diarreias, hepatite A e leptospirose.'),
 Q('sort','Médio','Classifique cada hábito:',['Protege a saúde','Prejudica a saúde',[['Dormir de 7 a 9 horas por noite',0],['Tabagismo',1],['Atividade física regular',0],['Consumo excessivo de álcool',1],['Alimentação variada',0],['Sedentarismo',1]]],null,'Sono adequado, exercício e dieta variada protegem; fumo, álcool em excesso e sedentarismo aumentam riscos.'),
 Q('quiz','Difícil','Qual macronutriente fornece mais energia por grama?',['Carboidratos','Proteínas','Lipídios','Vitaminas'],2,'Lipídios fornecem cerca de 9 kcal/g; carboidratos e proteínas, cerca de 4 kcal/g.'),
 Q('num','Médio','Quantos cromossomos possui uma célula somática humana normal?',[46,0,''],null,'São 23 pares, totalizando 46 cromossomos.'),
 Q('match','Difícil','Ligue a doença ao seu agente:',[['Malária','Protozoário Plasmodium'],['Gripe','Vírus Influenza'],['Tuberculose','Bactéria Mycobacterium'],['Ascaridíase','Verme nematódeo (Ascaris)']],null,'Cada doença tem um agente específico: protozoário, vírus, bactéria e helminto.'),
 Q('quiz','Difícil','Os anticorpos são produzidos por:',['Linfócitos B (plasmócitos)','Hemácias','Plaquetas','Neurônios'],0,'Ao serem ativados, os linfócitos B se diferenciam em plasmócitos que secretam anticorpos.'),
 Q('arena','Médio','Diante de uma pessoa inconsciente sem respirar, qual é a primeira atitude correta?',['Dar água à vítima','Acionar o SAMU (192) e iniciar compressões torácicas','Aguardar sem tocar na vítima','Colocar a vítima sentada'],1,'Acionar socorro e iniciar compressões contínuas aumenta as chances de sobrevivência.'),
 Q('quiz','Médio','A carência de qual vitamina causa o escorbuto?',['Vitamina A','Vitamina B12','Vitamina C','Vitamina K'],2,'O escorbuto decorre da falta de vitamina C (ácido ascórbico).'),
 Q('quiz','Difícil','Pela OMS, saúde é definida como:',['Ausência de doenças','Estado de completo bem-estar físico, mental e social','Capacidade de trabalhar','Ausência de sintomas físicos'],1,'A definição da OMS vai além da ausência de doença.'),
 Q('bubble','Difícil','Qual hormônio, produzido pelas suprarrenais, está associado à resposta prolongada ao estresse?',['Cortisol','Insulina','Melatonina','Ocitocina'],0,'O cortisol mobiliza energia e modula o sistema imune em situações de estresse.'),
 Q('order','Médio','Coloque na ordem o trajeto do alimento no sistema digestório:',['Boca','Esôfago','Estômago','Intestino delgado','Intestino grosso'],null,'Boca → esôfago → estômago → intestino delgado → intestino grosso.'),
 Q('quiz','Difícil','Imunidade de rebanho é:',['Proteção indireta de uma população quando grande parte dela está imune','Imunidade exclusiva de animais','Imunidade que dura a vida inteira','Imunidade criada só por antibióticos'],0,'Quando muitas pessoas estão imunes, a circulação do agente diminui e protege os mais vulneráveis.'),
 Q('num','Difícil','Uma dieta de 2.000 kcal/dia tem 55% das calorias vindas de carboidratos (1 g = 4 kcal). Quantos gramas de carboidrato isso representa?',[275,0,'g'],null,'55% de 2000 = 1100 kcal; 1100 ÷ 4 = 275 g.'),
 Q('quiz','Médio','A anemia ferropriva é causada principalmente pela carência de:',['Ferro','Cálcio','Iodo','Vitamina D'],0,'O ferro é necessário para formar hemoglobina.'),
 Q('quiz','Difícil','Qual é a quantidade mínima semanal de atividade aeróbica moderada recomendada pela OMS para adultos?',['30 minutos','75 minutos','150 minutos','500 minutos'],2,'A OMS recomenda ao menos 150 minutos semanais de atividade aeróbica moderada.'),
 Q('img','Médio','Para controlar o inseto da imagem, que se reproduz em água parada, a principal medida é:',['Eliminar recipientes que acumulam água parada','Usar mais lâmpadas em casa','Tomar antibióticos preventivos','Evitar ficar ao sol'],0,'Eliminar criadouros é a base do controle de Aedes aegypti, vetor da dengue, zika e chikungunya.','🦟💧'),
 Q('quiz','Médio','O uso crônico e excessivo de álcool afeta principalmente qual órgão responsável por metabolizá-lo?',['Fígado','Pulmão','Baço','Tireoide'],0,'O fígado metaboliza o álcool; o excesso pode levar a esteatose, hepatite alcoólica e cirrose.'),
 Q('quiz','Difícil','O exame de glicemia em jejum é utilizado principalmente no diagnóstico de:',['Diabetes mellitus','Anemia','Hipertensão','Osteoporose'],0,'A glicemia em jejum elevada é um dos critérios para diagnosticar diabetes.'),
],

];

/* ----------------------- ARMAZENAMENTO / UTILIDADES ----------------------- */
function loadJson($file) {
    if (!file_exists($file)) file_put_contents($file, '[]', LOCK_EX);
    $d = json_decode(file_get_contents($file), true);
    return is_array($d) ? $d : [];
}

function mutateJson($file, $fn) {
    $fp = fopen($file, 'c+');
    if (!$fp) return null;
    flock($fp, LOCK_EX);
    $d = json_decode(stream_get_contents($fp), true);
    if (!is_array($d)) $d = [];
    $res = $fn($d);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $res;
}

function ensureUser(&$P, $u, $areas) {
    if (!isset($P[$u]) || !is_array($P[$u])) $P[$u] = ['areas'=>[], 'created'=>time()];
    if (!isset($P[$u]['areas'])) $P[$u]['areas'] = [];
    if (!isset($P[$u]['streak'])) $P[$u]['streak'] = 0;
    foreach ($areas as $k => $_) {
        if (!isset($P[$u]['areas'][$k])) $P[$u]['areas'][$k] = ['index'=>0, 'score'=>0, 'done'=>false];
    }
}

function progressArea($p, $key) { return $p['areas'][$key] ?? ['index'=>0, 'score'=>0, 'done'=>false]; }
function totalScore($p) { $s = 0; foreach (($p['areas'] ?? []) as $a) $s += (int)($a['score'] ?? 0); return $s; }
function totalAnswered($p) { $s = 0; foreach (($p['areas'] ?? []) as $a) $s += (int)($a['index'] ?? 0); return $s; }

function perm($n, $seed) { mt_srand($seed); $p = range(0, $n - 1); shuffle($p); mt_srand(); return $p; }
function seedFor($u, $area, $idx) { return crc32($u.'|'.$area.'|'.$idx); }

function normWord($s) {
    $map = ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','í'=>'i','ì'=>'i','î'=>'i','ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c',
            'Á'=>'a','À'=>'a','Â'=>'a','Ã'=>'a','É'=>'e','Ê'=>'e','Í'=>'i','Ó'=>'o','Ô'=>'o','Õ'=>'o','Ú'=>'u','Ç'=>'c'];
    return preg_replace('/[^A-Z]/', '', strtoupper(strtr((string)$s, $map)));
}

function publicQ($q, $seed) {
    $o = ['t'=>$q['t'], 'q'=>$q['q']];
    $t = $q['t'];
    if ($t === 'vf') {
        $o['o'] = $q['o'];
    } elseif ($t === 'match') {
        $p = perm(count($q['o']), $seed);
        $o['L'] = array_column($q['o'], 0);
        $o['R'] = [];
        foreach ($p as $j) $o['R'][] = $q['o'][$j][1];
    } elseif ($t === 'sort') {
        $items = $q['o'][2];
        $p = perm(count($items), $seed);
        $o['B'] = [$q['o'][0], $q['o'][1]];
        $o['I'] = [];
        foreach ($p as $j) $o['I'][] = $items[$j][0];
    } elseif ($t === 'num') {
        $o['unit'] = $q['o'][2] ?? '';
    } elseif ($t === 'word') {
        $w = normWord($q['o'][0]);
        $l = str_split($w);
        $p = perm(count($l), $seed);
        $s = [];
        foreach ($p as $j) $s[] = $l[$j];
        if (implode('', $s) === $w && count($s) > 1) { $x = $s[0]; $s[0] = $s[1]; $s[1] = $x; }
        $o['L'] = $s;
    } else {
        $p = perm(count($q['o']), $seed);
        $o['o'] = [];
        foreach ($p as $j) $o['o'][] = $q['o'][$j];
    }
    return $o;
}

/* retorna [fração 0..1, texto da resposta correta] */
function gradeAnswer($q, $raw, $seed) {
    $t = $q['t'];
    if ($t === 'vf') {
        $ok = ($raw !== '' && (int)$raw === (int)$q['a']);
        return [$ok ? 1 : 0, $q['o'][$q['a']]];
    }
    if ($t === 'num') {
        $v = str_replace(',', '.', trim($raw));
        $ok = is_numeric($v) && abs((float)$v - (float)$q['o'][0]) <= (float)$q['o'][1] + 1e-9;
        return [$ok ? 1 : 0, str_replace('.', ',', (string)$q['o'][0]).' '.($q['o'][2] ?? '')];
    }
    if ($t === 'word') {
        $ok = (normWord($raw) !== '' && normWord($raw) === normWord($q['o'][0]));
        return [$ok ? 1 : 0, $q['o'][0]];
    }
    if ($t === 'sort') {
        $items = $q['o'][2];
        $n = count($items);
        $p = perm($n, $seed);
        $ans = json_decode($raw, true);
        $hits = 0;
        if (is_array($ans)) {
            for ($i = 0; $i < $n; $i++) {
                if (isset($ans[$i]) && is_int($ans[$i]) && $ans[$i] === (int)$items[$p[$i]][1]) $hits++;
            }
        }
        $txt = [];
        foreach ($items as $it) $txt[] = $it[0].' → '.$q['o'][(int)$it[1]];
        return [$hits / $n, implode(' | ', $txt)];
    }
    $n = count($q['o']);
    if ($t === 'match') {
        $p = perm($n, $seed);
        $ans = json_decode($raw, true);
        $hits = 0;
        if (is_array($ans)) {
            for ($i = 0; $i < $n; $i++) {
                if (isset($ans[$i]) && is_int($ans[$i]) && isset($p[$ans[$i]]) && $p[$ans[$i]] === $i) $hits++;
            }
        }
        $txt = [];
        foreach ($q['o'] as $pr) $txt[] = $pr[0].' → '.$pr[1];
        return [$hits / $n, implode(' | ', $txt)];
    }
    if ($t === 'order') {
        $p = perm($n, $seed);
        $ans = json_decode($raw, true);
        $ok = is_array($ans) && count($ans) === $n;
        if ($ok) {
            for ($k = 0; $k < $n; $k++) {
                if (!isset($ans[$k]) || !is_int($ans[$k]) || !isset($p[$ans[$k]]) || $p[$ans[$k]] !== $k) { $ok = false; break; }
            }
        }
        return [$ok ? 1 : 0, implode(' → ', $q['o'])];
    }
    $p = perm($n, $seed);
    $ok = ($raw !== '' && ctype_digit((string)$raw) && isset($p[(int)$raw]) && $p[(int)$raw] === (int)$q['a']);
    return [$ok ? 1 : 0, $t === 'pick' ? '' : $q['o'][$q['a']]];
}

/* ------------------------- DADOS / ADMIN INICIAL ------------------------- */
$users = loadJson(USERS_FILE);
$progress = loadJson(PROGRESS_FILE);

$hasAdmin = false;
foreach ($users as $u) { if (($u['username'] ?? '') === $ADMIN_USER) { $hasAdmin = true; break; } }
if (!$hasAdmin) {
    mutateJson(USERS_FILE, function(&$U) use ($ADMIN_USER, $ADMIN_PASS) {
        foreach ($U as $x) if (($x['username'] ?? '') === $ADMIN_USER) return;
        $U[] = ['username'=>$ADMIN_USER, 'password'=>password_hash($ADMIN_PASS, PASSWORD_DEFAULT), 'avatar'=>'mago', 'role'=>'admin', 'created'=>time()];
    });
    mutateJson(PROGRESS_FILE, function(&$P) use ($ADMIN_USER, $areas) { ensureUser($P, $ADMIN_USER, $areas); });
    $users = loadJson(USERS_FILE);
    $progress = loadJson(PROGRESS_FILE);
}

$error = '';

/* ------------------------------ CADASTRO / LOGIN ------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $avatar = $_POST['avatar'] ?? '';
    if (!preg_match('/^[a-zA-Z0-9_]{3,18}$/', $username)) $error = 'Use um nome de 3 a 18 caracteres, sem espaços ou símbolos especiais.';
    elseif (strlen($password) < 6) $error = 'A senha precisa ter pelo menos 6 caracteres.';
    elseif (!isset($avatars[$avatar])) $error = 'Selecione um personagem válido.';
    else {
        $ok = mutateJson(USERS_FILE, function(&$U) use ($username, $password, $avatar) {
            foreach ($U as $x) if (strtolower($x['username']) === strtolower($username)) return false;
            $U[] = ['username'=>$username, 'password'=>password_hash($password, PASSWORD_DEFAULT), 'avatar'=>$avatar, 'role'=>'player', 'created'=>time()];
            return true;
        });
        if (!$ok) $error = 'Esse nome de usuário já está em uso.';
        else {
            mutateJson(PROGRESS_FILE, function(&$P) use ($username, $areas) { ensureUser($P, $username, $areas); });
            session_regenerate_id(true);
            $_SESSION['user'] = $username;
            header('Location: ?page=dashboard'); exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    foreach ($users as $u) {
        if (strtolower($u['username']) === strtolower($username) && password_verify($password, $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $u['username'];
            header('Location: ?page=dashboard'); exit;
        }
    }
    $error = 'Usuário ou senha incorretos.';
}

if (isset($_GET['logout'])) { $_SESSION = []; session_destroy(); header('Location: index.php'); exit; }

$currentUser = null;
if (isset($_SESSION['user'])) {
    foreach ($users as $u) { if ($u['username'] === $_SESSION['user']) { $currentUser = $u; break; } }
}
$username = $currentUser['username'] ?? '';
$isAdmin = $currentUser && ($currentUser['role'] ?? '') === 'admin';

$page = $_GET['page'] ?? ($currentUser ? 'dashboard' : 'home');
if (!$currentUser && !in_array($page, ['home','login','register'])) $page = 'home';
if ($page === 'admin' && !$isAdmin) $page = 'dashboard';

/* --------------------------- API DO TABULEIRO --------------------------- */
if ($currentUser && ($_GET['api'] ?? '') === 'board') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $out = [];
    foreach ($users as $u) {
        if (($u['role'] ?? '') !== 'player') continue;
        $pp = $progress[$u['username']] ?? [];
        $sc = []; $n = 0;
        foreach ($areas as $k => $_) { $s = progressArea($pp, $k); $sc[$k] = (int)$s['score']; $n += (int)$s['index']; }
        $out[] = ['u'=>$u['username'], 'a'=>$u['avatar'], 's'=>$sc, 'n'=>$n];
    }
    echo json_encode(['players'=>$out, 'me'=>$username], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ------------------------------ ADMIN ------------------------------ */
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_action']) && csrfOk()) {
    $target = $_POST['target'] ?? '';
    if ($target !== '' && $target !== $ADMIN_USER) {
        if ($_POST['admin_action'] === 'reset') {
            mutateJson(PROGRESS_FILE, function(&$P) use ($target, $areas) { unset($P[$target]); ensureUser($P, $target, $areas); });
        } elseif ($_POST['admin_action'] === 'delete') {
            mutateJson(USERS_FILE, function(&$U) use ($target) { $U = array_values(array_filter($U, function($x) use ($target) { return $x['username'] !== $target; })); });
            mutateJson(PROGRESS_FILE, function(&$P) use ($target) { unset($P[$target]); });
        }
    }
    header('Location: ?page=admin'); exit;
}

/* --------------------------- SELEÇÃO DA QUESTÃO --------------------------- */
$mode = (($_GET['mode'] ?? 'area') === 'all') ? 'all' : 'area';
$selectedArea = $_GET['area'] ?? '';
$question = null; $activeArea = ''; $questionNumber = 0; $started = time(); $pub = null; $limit = 45; $streakNow = 0;

if ($currentUser && $page === 'play') {
    $res = mutateJson(PROGRESS_FILE, function(&$P) use ($username, $areas, $mode, $selectedArea, $questions) {
        ensureUser($P, $username, $areas);
        $u = &$P[$username];
        $area = $selectedArea;
        if ($mode === 'all') {
            $avail = [];
            foreach ($areas as $k => $_) if ($u['areas'][$k]['index'] < QPER) $avail[] = $k;
            if (!$avail) return ['complete'=>true];
            $act = $u['active_all'] ?? '';
            if (!in_array($act, $avail, true)) { $act = $avail[array_rand($avail)]; $u['active_all'] = $act; }
            $area = $act;
        }
        if (!isset($areas[$area])) return ['bad'=>true];
        $a = &$u['areas'][$area];
        if ($a['index'] >= QPER) return ['bad'=>true];
        $lim = tlimit($questions[$area][$a['index']]['t']);
        if (empty($a['started']) || time() - $a['started'] >= $lim + 3) $a['started'] = time();
        return ['area'=>$area, 'idx'=>$a['index'], 'started'=>$a['started'], 'streak'=>(int)$u['streak']];
    });
    if (!empty($res['complete'])) $page = 'complete';
    elseif (empty($res['area'])) $page = 'dashboard';
    else {
        $activeArea = $res['area'];
        $questionNumber = (int)$res['idx'];
        $started = (int)$res['started'];
        $streakNow = (int)$res['streak'];
        $question = $questions[$activeArea][$questionNumber];
        $limit = tlimit($question['t']);
        $pub = publicQ($question, seedFor($username, $activeArea, $questionNumber));
    }
}

/* --------------------------- RESPOSTA E PONTUAÇÃO --------------------------- */
if ($currentUser && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['answer_submit']) && csrfOk()) {
    $areaKey = $_POST['area'] ?? '';
    $raw = (string)($_POST['answer'] ?? '');
    $timedOut = isset($_POST['timed_out']);
    $pmode = (($_POST['mode'] ?? '') === 'all') ? 'all' : 'area';

    if (isset($areas[$areaKey])) {
        mutateJson(PROGRESS_FILE, function(&$P) use ($username, $areas, $areaKey, $raw, $timedOut, $pmode, $questions) {
            ensureUser($P, $username, $areas);
            $a = &$P[$username]['areas'][$areaKey];
            $idx = (int)$a['index'];
            if ($idx >= QPER || empty($a['started'])) return null;

            $q = $questions[$areaKey][$idx];
            $lim = tlimit($q['t']);
            $elapsed = time() - (int)$a['started'];
            list($frac, $ctext) = gradeAnswer($q, $raw, seedFor($username, $areaKey, $idx));
            $late = $timedOut || $elapsed > $lim + 3;

            $earned = 0; $sb = 0;
            if ($late || $frac < 1) {
                $P[$username]['streak'] = 0;
            }
            if (!$late) {
                $earned = (int)floor(10 * $frac);
                if ($frac >= 1) {
                    if ($elapsed <= $lim / 3) $earned += 5;
                    elseif ($elapsed <= 2 * $lim / 3) $earned += 2;
                    $P[$username]['streak'] = (int)$P[$username]['streak'] + 1;
                    $sb = min(5, $P[$username]['streak'] - 1);
                    $earned += $sb;
                }
            }

            $a['score'] = (int)$a['score'] + $earned;
            $a['index'] = $idx + 1;
            $a['done'] = ($idx + 1 >= QPER);
            $a['last_result'] = [
                'correct'=>(!$late && $frac >= 1), 'late'=>$late, 'earned'=>$earned, 'sb'=>$sb,
                'streak'=>(int)$P[$username]['streak'],
                'explanation'=>$q['e'], 'ctext'=>$ctext, 'question'=>$q['q']
            ];
            unset($a['started']);
            if ($pmode === 'all') unset($P[$username]['active_all']);
            return true;
        });
    }
    header('Location: ?page=result&area='.urlencode($areaKey).'&mode='.$pmode); exit;
}

$lastResult = null; $resultArea = '';
if ($currentUser && $page === 'result') {
    $resultArea = $_GET['area'] ?? '';
    if (!isset($areas[$resultArea])) $page = 'dashboard';
    else $lastResult = $progress[$username]['areas'][$resultArea]['last_result'] ?? null;
}

$meHtml = $currentUser ? charSvg($currentUser['avatar']) : '';
if ($currentUser && $meHtml === '') $meHtml = h($currentUser['avatar']);

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hub Game | Aprender é uma aventura</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap');
:root{--dark:#07191c;--mint:#62ead1;--mint2:#28cbb7;--muted:#a7b9bb}
*{box-sizing:border-box}
body{margin:0;font-family:'Nunito',sans-serif;background:#fff;color:#172326}
button,input{font-family:inherit}button{cursor:pointer}a{text-decoration:none;color:inherit}
.av{display:inline-block;width:100%;height:100%}.av svg{width:100%;height:100%;display:block}
.topbar{height:70px;display:flex;align-items:center;justify-content:space-between;padding:0 7%;background:var(--dark);color:#fff}
.logo{display:flex;align-items:center;gap:10px;font-size:23px;font-weight:900;letter-spacing:-1px}
.logo-mark{width:36px;height:36px;background:var(--mint);color:var(--dark);border-radius:12px 12px 12px 3px;display:grid;place-items:center;font-size:21px;transform:rotate(-7deg)}
.nav{display:flex;align-items:center;gap:22px;font-size:13px;font-weight:800;color:#c3d3d4}.nav a:hover{color:var(--mint)}
.pill{background:#fff;color:var(--dark)!important;border-radius:30px;padding:11px 23px;font-weight:900}
.btn{border:0;border-radius:30px;padding:14px 26px;font-weight:900;font-size:14px;display:inline-flex;align-items:center;justify-content:center;gap:8px;transition:.2s}
.btn:hover{transform:translateY(-2px)}.btn:disabled{opacity:.45;cursor:not-allowed;transform:none}
.btn-primary{background:var(--mint);color:#073033;box-shadow:0 6px 25px #39d8c34d}
.btn-light{background:#fff;color:#13282b}.btn-outline{border:1px solid #dce6e6;color:#19383b;background:#fff}
.hero{min-height:500px;background:radial-gradient(ellipse at 50% 110%,#38215f 0,transparent 48%),linear-gradient(180deg,#07191c,#0a1e24 58%,#21183e);position:relative;overflow:hidden;display:flex;align-items:flex-start;justify-content:center;text-align:center;color:#fff;padding:60px 20px 190px}
.stars{position:absolute;inset:0;opacity:.5;background-image:radial-gradient(#fff 1px,transparent 1px);background-size:67px 59px}
.hero-content{position:relative;z-index:2;max-width:560px}
.hero h1{font-size:clamp(38px,5vw,57px);line-height:1;font-weight:900;letter-spacing:-2px;margin:0 0 20px}.hero h1 span{color:var(--mint)}
.hero p{color:#c7d7d8;font-size:15px;max-width:390px;margin:0 auto 27px;line-height:1.7}
.hero-buttons{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.platform{position:absolute;bottom:0;left:0;width:100%;height:92px;background:linear-gradient(180deg,#43dfb6 0 15px,#168d78 15px 24px,#654d4e 24px,#382b42);clip-path:polygon(0 18%,100% 18%,100% 100%,0 100%)}
.cast{position:absolute;bottom:68px;left:0;right:0;display:flex;justify-content:center;gap:clamp(4px,1.8vw,24px);z-index:2}
.castc{width:clamp(34px,7.5vw,70px);height:clamp(40px,9vw,84px);animation:float 3s ease-in-out infinite}
.castc:nth-child(2n){animation-delay:.5s}.castc:nth-child(3n){animation-delay:1s}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
.section{padding:70px 8%}.intro{text-align:center;max-width:700px;margin:auto}
.section h2{font-size:34px;line-height:1.12;font-weight:900;letter-spacing:-1.2px;margin:0 0 14px}.section h2 span{color:#5d58a8}
.section p{color:#758184;line-height:1.7}
.feature-grid{max-width:950px;margin:48px auto 0;display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.feature{text-align:center;padding:24px 18px;border:1px solid #edf0f0;border-radius:20px}.feature-icon{font-size:35px}.feature h3{margin:12px 0 4px}.feature p{font-size:13px;margin:0}
.publish{background:#241a43;color:#fff;text-align:center;padding:65px 20px}.publish h2{font-size:30px;line-height:1.15}.publish h2 span{color:var(--mint)}
.publish p{max-width:480px;margin:15px auto 25px;color:#c2bbd6;font-size:13px;line-height:1.8}
.footer{padding:20px;background:#170f2f;color:#9d94b6;text-align:center;font-size:12px}
.auth-wrap{min-height:calc(100vh - 70px);background:linear-gradient(135deg,#07191c,#182e3c 65%,#292044);padding:45px 15px;display:grid;place-items:center}
.auth-card{width:min(100%,480px);background:#fff;border-radius:25px;padding:35px;box-shadow:0 20px 80px #0004}
.auth-card h2{margin:0 0 5px;font-size:27px;font-weight:900}.auth-card .sub{color:#819092;margin:0 0 24px;font-size:13px}
.field{margin:16px 0}.field label{display:block;font-weight:900;font-size:12px;margin-bottom:7px;color:#365054}
.field input[type=text],.field input[type=password],.field input:not([type]){width:100%;padding:14px;border:1px solid #dce6e6;border-radius:12px;outline:none;font-size:14px}
.field input:focus{border-color:var(--mint2);box-shadow:0 0 0 3px #62ead133}
.avatar-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:9px}
.avatar-choice{position:relative}.avatar-choice input{position:absolute;opacity:0}
.avatar-choice label{display:grid;place-items:center;height:78px;padding:6px;background:#f2f7f6;border:2px solid transparent;border-radius:14px;cursor:pointer}
.avatar-choice label .av{width:46px;height:54px}
.avatar-choice input:checked+label{border-color:var(--mint2);background:#e3faf5;transform:scale(1.05)}
.alert{background:#fff0ed;color:#b83f30;border-radius:12px;padding:12px;font-size:13px;margin:12px 0;font-weight:800}
.dashboard{min-height:calc(100vh - 70px);background:#f5f8f7;padding:40px 7%}
.welcome{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:28px;flex-wrap:wrap}
.welcome h1{margin:0;font-size:30px;font-weight:900}.welcome p{margin:5px 0;color:#7b898b}
.user-chip{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #e9eeee;border-radius:50px;padding:7px 16px 7px 9px;font-weight:900}
.user-chip .av{width:36px;height:42px}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:15px;margin-bottom:32px}
.stat{padding:20px;background:#fff;border-radius:18px;border:1px solid #edf1f0}.stat small{color:#899697;font-size:12px;font-weight:800}.stat strong{display:block;font-size:27px;margin-top:4px}
.xp{height:8px;background:#edf1f0;border-radius:10px;overflow:hidden;margin-top:8px}.xp div{height:100%;background:linear-gradient(90deg,#28cbb7,#a78bfa)}
.area-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:17px}
.area-card{background:#fff;border:1px solid #e8efed;border-radius:20px;padding:23px;transition:.2s}.area-card:hover{transform:translateY(-3px);box-shadow:0 10px 30px #1b444411}
.area-top{display:flex;align-items:center;justify-content:space-between}
.area-icon{width:53px;height:53px;display:grid;place-items:center;border-radius:16px;font-size:27px}
.area-card h3{margin:15px 0 3px}.area-card p{margin:0 0 14px;font-size:13px;color:#849193}
.progress-track{height:8px;background:#edf1f0;border-radius:10px;overflow:hidden;margin:13px 0 8px}.progress-fill{height:100%;border-radius:10px}
.area-meta{display:flex;justify-content:space-between;color:#849193;font-size:11px;font-weight:800}
.area-links{display:flex;gap:16px;margin-top:16px;font-size:13px;font-weight:900;color:#198d80}.area-links a:last-child{color:#7b898b}
.all-card{grid-column:1/-1;background:linear-gradient(110deg,#102f34,#1e2649);color:#fff;border-radius:22px;padding:25px;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}
.all-card p{color:#b7c8ca;margin:5px 0 0}.all-card h3{margin:0;font-size:22px}
.tag{font-size:11px;font-weight:900;border-radius:20px;padding:6px 11px;background:#edf7f4;color:#298b7e}.tag.level{background:#fff4df;color:#a87524}.tag.type{background:#efeafc;color:#6a52b8}
.game-layout{min-height:calc(100vh - 70px);padding:30px 15px;background:#f4f7f6}
.game-card{max-width:780px;margin:auto;background:#fff;border:1px solid #e8eeee;border-radius:24px;overflow:hidden;box-shadow:0 12px 40px #173b3d0c}
.game-header{padding:20px 25px;background:#0c292d;color:#fff}
.game-header-top{display:flex;justify-content:space-between;align-items:center;gap:10px}
.game-header h3{margin:0;font-size:18px}.game-header small{color:#b7cccc}
.hchips{display:flex;gap:8px;align-items:center}
.streak{background:#4a2a14;color:#ffc66e;padding:10px 13px;border-radius:30px;font-weight:900;font-size:13px}
.timer{background:#1e4245;padding:10px 15px;border-radius:30px;font-weight:900;color:var(--mint);min-width:85px;text-align:center}.timer.warning{background:#633b36;color:#ffb4a7}
.track{position:relative;margin-top:24px}.track .bar{height:6px;background:#294649;border-radius:10px;overflow:hidden}.track .bar div{height:100%;background:var(--mint)}
.walker{position:absolute;bottom:4px;width:26px;height:30px;transform:translateX(-50%);transition:left .9s ease}
.game-body{padding:30px}.question-meta{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.question{font-size:21px;line-height:1.4;font-weight:900;margin:20px 0;color:#193437}
.visual-question{height:270px;overflow:hidden;display:grid;place-items:center;margin:15px 0;background:#f1f9f7;border-radius:18px}
.zoomer{transition:transform 1s linear;transform-origin:center;display:grid;place-items:center;width:100%;height:100%}
.zoomer img{width:100%;height:100%;object-fit:contain;display:block}
.zoomer .emo{font-size:110px;line-height:1}
.options{display:grid;gap:11px}.options.two{grid-template-columns:1fr 1fr}.options.tiles{grid-template-columns:repeat(2,1fr)}
.option{display:flex;align-items:center;gap:13px;padding:15px;border:2px solid #e1e9e8;border-radius:14px;background:#fff;text-align:left;font-weight:800;font-size:14px;color:#193437;transition:.15s}
.option:hover{border-color:var(--mint2);background:#f1fbf9}.option.sel{border-color:var(--mint2);background:#dff8f3}
.option b{flex:none;width:26px;height:26px;border-radius:8px;background:#edf6f3;color:#378b78;display:grid;place-items:center;font-size:12px}
.options.tiles .option{justify-content:center;min-height:110px;position:relative}
.options.tiles .option b{position:absolute;top:8px;left:8px}
.arena{position:relative;height:310px;border-radius:18px;overflow:hidden;background:linear-gradient(180deg,#d7f5e3,#9fdca8);border:3px solid #fff;box-shadow:inset 0 0 0 2px #cfe9d6;touch-action:none;cursor:pointer}
.portals{position:absolute;top:8px;left:8px;right:8px;display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
.portal{min-height:96px;border-radius:14px 14px 40px 40px;background:#2a2150;color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;padding:8px;text-align:center;font-size:12px;font-weight:800;border:3px solid #55459a;transition:.15s}
.portal i{font-style:normal;font-size:20px}.portal.on{background:#0f7d6e;border-color:var(--mint);transform:scale(1.04);box-shadow:0 0 22px #62ead1aa}
.walker2{position:absolute;width:38px;height:44px;transform:translate(-50%,-50%);pointer-events:none;filter:drop-shadow(0 4px 0 #0003)}
.hint{font-size:12px;color:#879596;margin:10px 0 0;text-align:center}
.bubbles{position:relative;height:350px;border-radius:18px;overflow:hidden;background:linear-gradient(180deg,#e6f8ff,#cfeefb);border:3px solid #fff;box-shadow:inset 0 0 0 2px #bfe3f0}
.bubble{position:absolute;left:0;top:0;width:158px;padding:14px 12px;border-radius:40px;background:radial-gradient(circle at 30% 25%,#fff,#bfeaf5 70%);border:2px solid #8fd3e6;font-weight:800;font-size:12.5px;color:#12474f;display:flex;gap:7px;align-items:center;text-align:left;will-change:transform}
.bubble b{flex:none;width:22px;height:22px;border-radius:50%;background:#fff;display:grid;place-items:center;font-size:11px}
.bubble.sel{background:radial-gradient(circle at 30% 25%,#fff,#62ead1);border-color:#0f9e8c;box-shadow:0 0 0 4px #62ead155}
.match{display:grid;grid-template-columns:1fr 1fr;gap:18px}.match>div{display:grid;gap:9px;align-content:start}
.chip{padding:13px;border:2px solid #e1e9e8;border-radius:12px;background:#fff;font-weight:800;font-size:13px;color:#193437;text-align:left}
.chip.act{border-color:#193437;box-shadow:0 0 0 3px #19343722}
.c0{background:#dff8f3;border-color:#28cbb7}.c1{background:#fff0d6;border-color:#f4bd65}.c2{background:#efe7ff;border-color:#a78bfa}.c3{background:#ffe3ec;border-color:#f28eae}.c4{background:#e1efff;border-color:#6aa6f0}
.sortcard{text-align:center;font-size:20px;font-weight:900;padding:30px 16px;border-radius:18px;background:#f1f9f7;border:2px dashed #28cbb7;margin:6px 0 14px;min-height:112px;display:grid;place-items:center;color:#193437}
.buckets{display:grid;grid-template-columns:1fr 1fr;gap:12px}.bucket{padding:18px;border-radius:16px;border:0;font-weight:900;font-size:15px}
.b0{background:#dff8f3;color:#0f6b5f}.b1{background:#ffe3ec;color:#a02c52}
.dots{display:flex;gap:6px;justify-content:center;margin-top:14px}.dots i{width:10px;height:10px;border-radius:50%;background:#dfe8e7}.dots i.on{background:#28cbb7}.dots i.cur{background:#193437}
.undo{display:block;margin:10px auto 0;border:0;background:none;color:#829091;font-weight:900;font-size:12px}
.tiles{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin:12px 0}
.tile{width:42px;height:48px;border-radius:10px;border:2px solid #cfe0de;background:#fff;font-weight:900;font-size:20px;color:#193437}
.tile.used{opacity:.25}.slots .tile{background:#f1f9f7;border-color:#28cbb7;cursor:default}
.numinput{display:flex;gap:10px;align-items:center;justify-content:center;margin:20px 0}
.numinput input{width:min(260px,70%);padding:16px;border:3px solid #28cbb7;border-radius:16px;font-size:26px;font-weight:900;text-align:center;outline:none}
.numinput span{font-weight:900;color:#6b7b7d}
.game-bottom{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:25px;flex-wrap:wrap}.game-bottom a{color:#829091;font-size:12px;font-weight:900}
.result-box{max-width:650px;margin:45px auto;background:#fff;border-radius:25px;padding:38px;text-align:center;box-shadow:0 15px 45px #173b3d12}
.result-icon{font-size:65px}.result-box h1{font-size:30px;margin:10px 0}.result-box p{color:#758587;line-height:1.7}
.points-earned{font-size:34px;font-weight:900;color:#169c89;margin:16px}
.combo{display:inline-block;background:#fff0d6;color:#a8641a;font-weight:900;border-radius:30px;padding:8px 16px;font-size:13px;margin-bottom:12px}
.mini{position:relative;height:42px;margin:6px 0 18px}.mini .bar{position:absolute;left:0;right:0;bottom:6px;height:8px;background:#edf1f0;border-radius:10px}
.mini .walker{width:30px;height:36px;bottom:12px;left:0;transition:left 1.2s ease}
.board-page{min-height:calc(100vh - 70px);background:#f4f7f6;padding:30px 5%}
.board-title{text-align:center;margin-bottom:18px}.board-title h1{font-size:32px;margin:0}.board-title p{color:#849193;margin:6px 0 0}
.tabs{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-bottom:20px}
.tab{border:1px solid #dce6e6;background:#fff;border-radius:30px;padding:9px 16px;font-weight:900;font-size:12px;color:#365054}.tab.on{background:#0c292d;color:#fff;border-color:#0c292d}
.board-layout{max-width:1200px;margin:auto;display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start}
.map{position:relative;aspect-ratio:800/420;border-radius:25px;overflow:hidden;background:radial-gradient(ellipse at 50% 50%,#d8f5dd,#a9dcae 65%,#8ec995);border:8px solid #fff;box-shadow:0 8px 30px #234a2912}
.map svg{position:absolute;inset:0;width:100%;height:100%}
.deco{position:absolute;font-size:clamp(14px,2.6vw,28px);opacity:.75}
.flag{position:absolute;transform:translate(-50%,-100%);font-size:clamp(22px,4vw,44px);text-align:center;line-height:1}.flag small{display:block;font-size:10px;font-weight:900;color:#275e44}
.pl{position:absolute;display:flex;flex-direction:column;align-items:center;transform:translate(-50%,-88%);z-index:3;transition:left 1.2s ease,top 1.2s ease}
.pl .pa{width:clamp(26px,4.4vw,40px);height:clamp(30px,5vw,46px);filter:drop-shadow(0 3px 0 #0003)}
.pl strong{background:#163a37;color:#fff;border-radius:8px;padding:2px 6px;font-size:10px;max-width:84px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pl small{color:#17432f;font-weight:900;font-size:10px;background:#ffffffcc;border-radius:6px;padding:0 4px}
.pl.me strong{background:#c2410c}.pl.me{z-index:5}
.ranking{background:#fff;border-radius:20px;padding:20px;border:1px solid #e8eeee}.ranking h3{margin:0 0 12px}
.rank-item{display:flex;align-items:center;gap:9px;padding:9px 0;border-bottom:1px solid #eff2f1}
.rank-number{width:26px;height:26px;border-radius:8px;background:#edf6f3;color:#378b78;display:grid;place-items:center;font-size:12px;font-weight:900}
.rank-av{width:26px;height:30px}.rank-name{flex:1;font-weight:900;font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.rank-score{font-size:12px;font-weight:900;color:#198c7d}
.rank-me{margin-top:12px;background:#fff4df;border-radius:12px;padding:10px;font-size:12px;font-weight:800;color:#8a5d12}
.empty-state{text-align:center;padding:30px 15px;color:#819092;font-size:13px}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:14px;overflow:hidden}th,td{padding:12px;text-align:left;font-size:13px;border-bottom:1px solid #eef2f1}th{background:#0c292d;color:#fff}
.mini-btn{border:0;border-radius:8px;padding:7px 11px;font-weight:900;font-size:11px;background:#eef2f1;margin-right:5px}.mini-btn.red{background:#fde2de;color:#b83f30}
@media(max-width:800px){.nav{gap:12px}.feature-grid{grid-template-columns:1fr}.board-layout{grid-template-columns:1fr}.match{grid-template-columns:1fr}.stats{grid-template-columns:1fr 1fr}}
@media(max-width:600px){.topbar{padding:0 17px;height:62px}.nav{gap:10px;font-size:11px}.section{padding:50px 20px}.dashboard{padding:27px 17px}.area-grid{grid-template-columns:1fr}.auth-card{padding:25px 20px}.game-body{padding:22px 17px}.question{font-size:18px}.portals{grid-template-columns:1fr 1fr}.arena{height:380px}.options.two{grid-template-columns:1fr}.bubbles{height:420px}.visual-question{height:220px}}
</style>
</head>
<body>

<?php if ($currentUser): ?>
<script>
window.SFX=(function(){
    var ctx=null;
    function muted(){try{return localStorage.getItem('hubmute')==='1'}catch(e){return false}}
    return {
        muted:muted,
        toggle:function(){try{localStorage.setItem('hubmute',muted()?'0':'1')}catch(e){}return !muted();},
        play:function(k){
            if(muted())return;
            try{
                ctx=ctx||new (window.AudioContext||window.webkitAudioContext)();
                var seq={ok:[523,659,784],streak:[523,659,784,1046],bad:[220,165],tick:[660]}[k]||[];
                seq.forEach(function(f,i){
                    var o=ctx.createOscillator(),g=ctx.createGain();
                    o.type='triangle';o.frequency.value=f;g.gain.value=.08;
                    o.connect(g);g.connect(ctx.destination);
                    var s=ctx.currentTime+i*.11;o.start(s);
                    g.gain.exponentialRampToValueAtTime(.0001,s+.2);o.stop(s+.22);
                });
            }catch(e){}
        }
    };
})();
</script>
<?php endif; ?>

<header class="topbar">
    <a href="index.php" class="logo"><span class="logo-mark">H</span>Hub game</a>
    <nav class="nav">
        <?php if ($currentUser): ?>
            <a href="?page=dashboard">Jogar</a>
            <a href="?page=board">Tabuleiro</a>
            <?php if ($isAdmin): ?><a href="?page=admin">Admin</a><?php endif; ?>
            <a href="#" id="muteBtn" title="Som">🔊</a>
            <a href="?logout=1">Sair</a>
        <?php else: ?>
            <a href="#features">Recursos</a>
            <a href="?page=login" class="pill">Entrar</a>
        <?php endif; ?>
    </nav>
</header>
<?php if ($currentUser): ?>
<script>
(function(){var b=document.getElementById('muteBtn');function s(){b.textContent=SFX.muted()?'🔇':'🔊';}s();b.onclick=function(e){e.preventDefault();SFX.toggle();s();SFX.play('tick');};})();
</script>
<?php endif; ?>

<?php if ($page === 'home'): ?>

<section class="hero">
    <div class="stars"></div>
    <div class="hero-content">
        <div style="color:var(--mint);font-size:12px;font-weight:900;letter-spacing:3px;margin-bottom:15px;">APRENDER NUNCA FOI TÃO DIVERTIDO</div>
        <h1>Conhecimento<br>em forma de <span>aventura.</span></h1>
        <p>Explore diferentes mundos, desafie sua mente, acumule pontos e descubra até onde seu conhecimento pode levar você.</p>
        <div class="hero-buttons">
            <a href="?page=register" class="btn btn-primary">Começar a jogar ✦</a>
            <a href="?page=login" class="btn btn-light">Entrar na conta</a>
        </div>
    </div>
    <div class="cast"><?php foreach ($avatars as $k=>$n) echo av($k,'castc'); ?></div>
    <div class="platform"></div>
</section>

<section class="section" id="features">
    <div class="intro">
        <h2>Aprendizado inteligente,<br><span>diversão de verdade.</span></h2>
        <p>Desafios, curiosidade, raciocínio e competição saudável. Cada resposta é uma chance de aprender algo novo.</p>
    </div>
    <div class="feature-grid">
        <div class="feature"><div class="feature-icon">🎮</div><h3>Jogue do seu jeito</h3><p>Teclado, mouse ou toque. Escolha uma área ou misture todas.</p></div>
        <div class="feature"><div class="feature-icon">🧩</div><h3>11 tipos de desafio</h3><p>Zoom em imagens, bolhas, arena, classificação relâmpago, ligar, ordenar e mais.</p></div>
        <div class="feature"><div class="feature-icon">🔥</div><h3>Sequências e níveis</h3><p>Acerte em sequência, ganhe bônus, suba de nível e corra no tabuleiro.</p></div>
    </div>
</section>

<section class="publish">
    <h2>Seu conhecimento<br>é seu <span>maior poder.</span></h2>
    <p>Escolha seu personagem, explore os quatro mundos e acompanhe sua evolução. São <?=$TOTALQ?> perguntas para colocar sua mente em movimento.</p>
    <a href="?page=register" class="btn btn-primary">Entrar nessa aventura →</a>
</section>
<footer class="footer">HUB GAME · Aprender é uma aventura.</footer>

<?php elseif ($page === 'login' || $page === 'register'): ?>

<section class="auth-wrap">
    <div class="auth-card">
        <div style="font-size:35px;margin-bottom:10px;">🎮</div>
        <?php if ($page === 'register'): ?>
            <h2>Crie seu personagem</h2>
            <p class="sub">Sua aventura começa com uma identidade.</p>
            <?php if ($error): ?><div class="alert"><?=h($error)?></div><?php endif; ?>
            <form method="POST">
                <div class="field">
                    <label>ESCOLHA SEU PERSONAGEM</label>
                    <div class="avatar-grid">
                        <?php $i=0; foreach ($avatars as $k=>$n): ?>
                        <div class="avatar-choice">
                            <input type="radio" name="avatar" id="av<?=$i?>" value="<?=h($k)?>" <?=$i===0?'checked':''?>>
                            <label for="av<?=$i?>" title="<?=h($n)?>"><?=av($k)?></label>
                        </div>
                        <?php $i++; endforeach; ?>
                    </div>
                </div>
                <div class="field">
                    <label>NOME DE USUÁRIO ÚNICO</label>
                    <input name="username" required minlength="3" maxlength="18" pattern="[a-zA-Z0-9_]+" placeholder="Ex.: aventureiro123">
                    <small style="color:#899697;">3 a 18 caracteres: letras, números ou _.</small>
                </div>
                <div class="field"><label>SENHA</label><input type="password" name="password" required minlength="6" placeholder="Crie uma senha"></div>
                <button class="btn btn-primary" name="register" value="1" style="width:100%;margin-top:8px;">Criar minha conta →</button>
            </form>
            <p style="text-align:center;font-size:13px;margin-top:20px;">Já tem conta? <a href="?page=login" style="color:#159b8b;font-weight:900;">Entrar</a></p>
        <?php else: ?>
            <h2>Que bom ter você de volta!</h2>
            <p class="sub">Entre e continue de onde sua aventura parou.</p>
            <?php if ($error): ?><div class="alert"><?=h($error)?></div><?php endif; ?>
            <form method="POST">
                <div class="field"><label>NOME DE USUÁRIO</label><input name="username" required placeholder="Seu nome de usuário"></div>
                <div class="field"><label>SENHA</label><input type="password" name="password" required placeholder="Sua senha"></div>
                <button class="btn btn-primary" name="login" value="1" style="width:100%;margin-top:10px;">Entrar no Hub Game →</button>
            </form>
            <p style="text-align:center;font-size:13px;margin-top:20px;">Ainda não tem conta? <a href="?page=register" style="color:#159b8b;font-weight:900;">Cadastrar</a></p>
        <?php endif; ?>
    </div>
</section>

<?php elseif ($page === 'dashboard' && $currentUser): ?>
<?php
$p = $progress[$username] ?? ['areas'=>[]];
$score = totalScore($p); $answered = totalAnswered($p); $completedAreas = 0;
foreach ($areas as $key=>$a) if (progressArea($p,$key)['index'] >= QPER) $completedAreas++;
list($lv, $lvName, $into, $need) = levelInfo($score);
?>
<main class="dashboard">
    <div class="welcome">
        <div><h1>Olá, <?=h($username)?>! 👋</h1><p>Pronto para descobrir algo novo hoje?</p></div>
        <div class="user-chip"><?=av($currentUser['avatar'])?> <?=h($username)?></div>
    </div>
    <div class="stats">
        <div class="stat"><small>⭐ SUA PONTUAÇÃO</small><strong><?=number_format($score,0,',','.')?> <span style="font-size:13px;color:#899697">/ <?=number_format($MAXTOTAL,0,',','.')?></span></strong></div>
        <div class="stat"><small>🎖️ NÍVEL <?=$lv?></small><strong style="font-size:20px"><?=h($lvName)?></strong><div class="xp"><div style="width:<?=($into/$need)*100?>%"></div></div></div>
        <div class="stat"><small>🔥 SEQUÊNCIA ATUAL</small><strong><?=(int)($p['streak'] ?? 0)?> acertos</strong></div>
        <div class="stat"><small>🧩 RESPONDIDAS</small><strong><?=$answered?> / <?=$TOTALQ?></strong></div>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap;margin-bottom:17px;">
        <div><h2 style="margin:0;font-size:23px;">Escolha seu próximo desafio</h2><p style="margin:3px 0;color:#839091;font-size:13px;">Cada mundo possui <?=QPER?> desafios. Você pode sair e voltar de onde parou. Mundos concluídos: <?=$completedAreas?>/4.</p></div>
        <a href="?page=board" class="btn btn-outline">🏆 Ver tabuleiro</a>
    </div>
    <div class="area-grid">
        <?php foreach ($areas as $key=>$a):
            $st = progressArea($p,$key); $idx = min(QPER,(int)$st['index']); $percent = ($idx/QPER)*100; $done = $idx >= QPER; ?>
        <article class="area-card">
            <div class="area-top">
                <div class="area-icon" style="background:<?=h($a['color'])?>25;"><?=h($a['icon'])?></div>
                <span class="tag"><?=$done?'CONCLUÍDO':QPER.' DESAFIOS'?></span>
            </div>
            <h3><?=h($a['name'])?></h3><p><?=h($a['description'])?></p>
            <div class="progress-track"><div class="progress-fill" style="width:<?=$percent?>%;background:<?=h($a['color'])?>;"></div></div>
            <div class="area-meta"><span><?=$idx?> de <?=QPER?> questões</span><span><?=number_format((int)$st['score'])?> pontos</span></div>
            <div class="area-links">
                <?php if (!$done): ?><a href="?page=play&area=<?=$key?>"><?=$idx>0?'Continuar aventura →':'Começar →'?></a><?php else: ?><span>🏁 Mundo completo</span><?php endif; ?>
                <a href="?page=board&view=<?=$key?>">Ranking do tema</a>
            </div>
        </article>
        <?php endforeach; ?>
        <div class="all-card">
            <div><h3>🌌 Todas as áreas</h3><p>Desafios dos quatro mundos em ordem aleatória (o tema aparece sempre no topo).</p></div>
            <a href="?page=play&mode=all" class="btn btn-primary">Jogar modo misto →</a>
        </div>
    </div>
</main>

<?php elseif ($page === 'play' && $currentUser && $question): ?>
<?php
$elapsed = max(0, time() - $started);
$remaining = max(0, $limit - $elapsed);
$pp = ($questionNumber / QPER) * 100;
?>
<main class="game-layout">
    <div class="game-card">
        <div class="game-header">
            <div class="game-header-top">
                <div>
                    <small>VOCÊ ESTÁ EXPLORANDO</small>
                    <h3><?=h($areas[$activeArea]['icon'])?> <?=h($areas[$activeArea]['name'])?></h3>
                </div>
                <div class="hchips">
                    <div class="streak">🔥 x<?=$streakNow?></div>
                    <div class="timer" id="timer">00:<?=str_pad($remaining,2,'0',STR_PAD_LEFT)?></div>
                </div>
            </div>
            <div class="track">
                <span class="walker" style="left:<?=max(3,min(97,$pp))?>%"><?=av($currentUser['avatar'])?></span>
                <div class="bar"><div style="width:<?=$pp?>%"></div></div>
            </div>
        </div>
        <div class="game-body">
            <div class="question-meta">
                <span class="tag">DESAFIO <?=($questionNumber+1)?> / <?=QPER?></span>
                <span class="tag level"><?=h($question['l'])?></span>
                <span class="tag type"><?=h($typeNames[$question['t']])?></span>
            </div>
            <div class="question"><?=h($question['q'])?></div>
            <?php if ($question['t'] === 'img'): ?>
            <div class="visual-question"><div class="zoomer" id="vis">
                <?php if (!empty($question['u'])): ?>
                    <img src="<?=h($question['u'])?>" alt="Imagem do desafio" referrerpolicy="no-referrer" data-fb="<?=h($question['v'])?>" onerror="var d=document.createElement('span');d.className='emo';d.textContent=this.dataset.fb;this.replaceWith(d)">
                <?php else: ?>
                    <span class="emo"><?=h($question['v'])?></span>
                <?php endif; ?>
            </div></div>
            <?php endif; ?>

            <form method="POST" id="answerForm">
                <input type="hidden" name="answer_submit" value="1">
                <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
                <input type="hidden" name="area" value="<?=h($activeArea)?>">
                <input type="hidden" name="mode" value="<?=h($mode)?>">
                <input type="hidden" name="answer" id="answer" value="">
                <div id="qbox"></div>
                <div class="game-bottom">
                    <a href="?page=dashboard" onclick="return confirm('Deseja sair agora? Seu progresso e seus pontos serão mantidos.')">← Sair e salvar progresso</a>
                    <button type="submit" id="confirm" class="btn btn-primary" disabled>Confirmar resposta →</button>
                </div>
            </form>
        </div>
    </div>
    <p style="text-align:center;color:#879596;font-size:12px;margin-top:17px;">⏱️ Acerte rápido para ganhar pontos extras e mantenha a sequência 🔥 para bônus. Atalhos: 1–4 escolhem, Enter confirma.</p>
</main>

<script>
(function(){
    const Q = <?=json_encode($pub, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS)?>;
    const ME = <?=json_encode($meHtml, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS)?>;
    const LIMIT = <?=(int)$limit?>;
    let remaining = <?=(int)$remaining?>;
    const $ = s => document.querySelector(s);
    const box=$('#qbox'), ans=$('#answer'), btn=$('#confirm'), form=$('#answerForm'), timer=$('#timer'), vis=$('#vis');
    let submitted = false, onKey = null;

    function setAns(v){ ans.value = v; btn.disabled = (v === ''); }
    function el(tag, cls){ const e=document.createElement(tag); if(cls) e.className=cls; return e; }
    function hint(t){ const h=el('p','hint'); h.textContent=t; box.appendChild(h); }

    /* ---- quiz / vf / img / pick ---- */
    function choose(i){
        document.querySelectorAll('.option,.bubble').forEach((o,j)=>o.classList.toggle('sel', i===j));
        setAns(String(i)); SFX.play('tick');
    }
    function buildChoice(){
        const w = el('div','options'+(Q.t==='pick'?' tiles':'')+(Q.t==='vf'?' two':''));
        Q.o.forEach((o,i)=>{
            const b=el('button','option'); b.type='button';
            const k=el('b'); k.textContent = Q.t==='vf' ? (i?'F':'V') : (i+1);
            const s=el('span');
            if(Q.t==='pick') s.innerHTML=o; else s.textContent=o;
            b.append(k,s); b.onclick=()=>choose(i); w.appendChild(b);
        });
        box.appendChild(w);
    }

    /* ---- bolhas ---- */
    function buildBubble(){
        const A=el('div','bubbles'); box.appendChild(A);
        const items=[];
        Q.o.forEach((o,i)=>{
            const b=el('button','bubble'); b.type='button';
            const k=el('b'); k.textContent=i+1; const s=el('span'); s.textContent=o; b.append(k,s);
            b.onclick=()=>choose(i); A.appendChild(b);
            items.push({e:b,x:Math.random()*Math.max(10,A.clientWidth-170),y:Math.random()*Math.max(10,A.clientHeight-80),
                vx:(Math.random()<.5?-1:1)*(28+Math.random()*28),vy:(Math.random()<.5?-1:1)*(22+Math.random()*26)});
        });
        hint('Clique na bolha com a resposta certa (ou use as teclas 1 a 4).');
        let last=performance.now();
        function loop(t){
            if(submitted) return;
            const dt=Math.min(.05,(t-last)/1000); last=t;
            items.forEach(it=>{
                if(!it.e.matches(':hover')){ it.x+=it.vx*dt; it.y+=it.vy*dt; }
                const w=it.e.offsetWidth,h=it.e.offsetHeight;
                if(it.x<0){it.x=0;it.vx=Math.abs(it.vx);}
                if(it.x>A.clientWidth-w){it.x=A.clientWidth-w;it.vx=-Math.abs(it.vx);}
                if(it.y<0){it.y=0;it.vy=Math.abs(it.vy);}
                if(it.y>A.clientHeight-h){it.y=A.clientHeight-h;it.vy=-Math.abs(it.vy);}
                it.e.style.transform='translate('+it.x+'px,'+it.y+'px)';
            });
            requestAnimationFrame(loop);
        }
        requestAnimationFrame(loop);
    }

    /* ---- arena ---- */
    function buildArena(){
        const A=el('div','arena'), P=el('div','portals'), H=el('div','walker2');
        H.innerHTML = ME;
        Q.o.forEach(o=>{ const d=el('div','portal'); d.innerHTML='<i>🌀</i>'; const s=el('span'); s.textContent=o; d.appendChild(s); P.appendChild(d); });
        A.append(P,H); box.appendChild(A);
        hint('Mova com as setas/WASD ou clique/toque no cenário. Entre em um portal para escolher a resposta.');
        let x=A.clientWidth/2, y=A.clientHeight-44, tx=null, ty=null; const keys={}; const SP=240;
        const map={arrowleft:'l',a:'l',arrowright:'r',d:'r',arrowup:'u',w:'u',arrowdown:'d',s:'d'};
        document.addEventListener('keydown',e=>{ const k=map[e.key.toLowerCase()]; if(k){keys[k]=true; e.preventDefault();} });
        document.addEventListener('keyup',e=>{ const k=map[e.key.toLowerCase()]; if(k) keys[k]=false; });
        A.addEventListener('pointerdown',e=>{ const r=A.getBoundingClientRect(); tx=e.clientX-r.left; ty=e.clientY-r.top; });
        let last=performance.now();
        function loop(t){
            if(submitted) return;
            const dt=Math.min(.05,(t-last)/1000); last=t;
            let dx=(keys.r?1:0)-(keys.l?1:0), dy=(keys.d?1:0)-(keys.u?1:0);
            if(dx||dy){ tx=null; const l=Math.hypot(dx,dy); x+=dx/l*SP*dt; y+=dy/l*SP*dt; }
            else if(tx!==null){ const vx=tx-x, vy=ty-y, d=Math.hypot(vx,vy); if(d<4) tx=null; else { const st=Math.min(d,SP*dt); x+=vx/d*st; y+=vy/d*st; } }
            x=Math.max(20,Math.min(A.clientWidth-20,x)); y=Math.max(20,Math.min(A.clientHeight-20,y));
            H.style.left=x+'px'; H.style.top=y+'px';
            const ar=A.getBoundingClientRect();
            P.querySelectorAll('.portal').forEach((p,i)=>{
                const r=p.getBoundingClientRect();
                const l=r.left-ar.left, tp=r.top-ar.top;
                if(x>l && x<l+r.width && y>tp && y<tp+r.height){
                    P.querySelectorAll('.portal').forEach((q,j)=>q.classList.toggle('on',i===j));
                    if(ans.value!==String(i)){ setAns(String(i)); SFX.play('tick'); }
                }
            });
            requestAnimationFrame(loop);
        }
        requestAnimationFrame(loop);
    }

    /* ---- ligar conceitos ---- */
    function buildMatch(){
        const n=Q.L.length, map=new Array(n).fill(null); let act=null;
        const w=el('div','match'), cl=el('div'), cr=el('div'); w.append(cl,cr); box.appendChild(w);
        hint('Clique em um conceito à esquerda e depois na definição correspondente à direita.');
        function upd(){ setAns(map.every(v=>v!==null)?JSON.stringify(map):''); }
        function draw(){
            cl.innerHTML=''; cr.innerHTML='';
            Q.L.forEach((t,i)=>{
                const b=el('button','chip'+(act===i?' act':'')+(map[i]!==null?' c'+(i%5):'')); b.type='button'; b.textContent=t;
                b.onclick=()=>{ map[i]=null; act=i; draw(); upd(); SFX.play('tick'); };
                cl.appendChild(b);
            });
            Q.R.forEach((t,j)=>{
                const li=map.indexOf(j);
                const b=el('button','chip'+(li>=0?' c'+(li%5):'')); b.type='button'; b.textContent=t;
                b.onclick=()=>{
                    if(act===null){ if(li>=0){ act=li; map[li]=null; draw(); upd(); } return; }
                    const o=map.indexOf(j); if(o>=0) map[o]=null;
                    map[act]=j; act=null; draw(); upd(); SFX.play('tick');
                };
                cr.appendChild(b);
            });
        }
        draw();
    }

    /* ---- ordenar ---- */
    function buildOrder(){
        const seq=[]; const w=el('div','options'); box.appendChild(w);
        hint('Clique nos itens na ordem correta. Clique novamente para remover.');
        function draw(){
            w.innerHTML='';
            Q.o.forEach((o,i)=>{
                const pos=seq.indexOf(i);
                const b=el('button','option'+(pos>=0?' sel':'')); b.type='button';
                const k=el('b'); k.textContent = pos>=0 ? (pos+1) : '•';
                const s=el('span'); s.textContent=o; b.append(k,s);
                b.onclick=()=>{ if(pos>=0) seq.splice(pos,1); else seq.push(i); draw(); setAns(seq.length===Q.o.length?JSON.stringify(seq):''); SFX.play('tick'); };
                w.appendChild(b);
            });
        }
        draw();
    }

    /* ---- classificação relâmpago ---- */
    function buildSort(){
        const n=Q.I.length, res=new Array(n).fill(null); let cur=0;
        const card=el('div','sortcard'), bk=el('div','buckets'), dots=el('div','dots'), undo=el('button','undo');
        undo.type='button'; undo.textContent='↩ Desfazer última';
        box.append(card,bk,dots,undo);
        hint('Escolha a categoria de cada cartão. Atalhos: ← / → ou 1 / 2.');
        function pick(v){
            if(cur>=n) return;
            res[cur]=v; cur++; draw(); SFX.play('tick');
            if(cur>=n) setAns(JSON.stringify(res));
        }
        undo.onclick=()=>{ if(cur>0){ cur--; res[cur]=null; setAns(''); draw(); } };
        function draw(){
            card.textContent = cur<n ? Q.I[cur] : '✅ Tudo classificado! Confirme sua resposta.';
            bk.innerHTML='';
            [0,1].forEach(v=>{
                const b=el('button','bucket b'+v); b.type='button'; b.textContent=(v?'→ ':'← ')+Q.B[v]; b.disabled=(cur>=n);
                b.onclick=()=>pick(v); bk.appendChild(b);
            });
            dots.innerHTML='';
            for(let i=0;i<n;i++){ const d=el('i', i<cur?'on':(i===cur?'cur':'')); dots.appendChild(d); }
        }
        onKey=function(e){
            if(e.key==='ArrowLeft'||e.key==='1'){ pick(0); e.preventDefault(); }
            if(e.key==='ArrowRight'||e.key==='2'){ pick(1); e.preventDefault(); }
        };
        draw();
    }

    /* ---- cálculo rápido ---- */
    function buildNum(){
        const w=el('div','numinput'), inp=el('input'); inp.type='text'; inp.inputMode='decimal'; inp.placeholder='Sua resposta'; inp.autocomplete='off';
        w.appendChild(inp);
        if(Q.unit){ const u=el('span'); u.textContent=Q.unit; w.appendChild(u); }
        box.appendChild(w);
        inp.addEventListener('input',()=>{ inp.value=inp.value.replace(/[^0-9,.\-]/g,''); setAns(inp.value.trim()); });
        hint('Digite o número e pressione Enter.');
        setTimeout(()=>inp.focus(),50);
    }

    /* ---- desembaralhe ---- */
    function buildWord(){
        const n=Q.L.length, seq=[];
        const slots=el('div','tiles slots'), pool=el('div','tiles'), clr=el('button','undo');
        clr.type='button'; clr.textContent='⌫ Apagar última letra';
        box.append(slots,pool,clr);
        hint('Clique nas letras (ou digite no teclado) para formar a palavra. Backspace apaga.');
        function draw(){
            slots.innerHTML=''; pool.innerHTML='';
            for(let i=0;i<n;i++){ const s=el('button','tile'); s.type='button'; s.textContent = i<seq.length ? Q.L[seq[i]] : ''; slots.appendChild(s); }
            Q.L.forEach((c,i)=>{ const b=el('button','tile'+(seq.indexOf(i)>=0?' used':'')); b.type='button'; b.textContent=c; b.onclick=()=>add(i); pool.appendChild(b); });
            setAns(seq.length===n ? seq.map(i=>Q.L[i]).join('') : '');
        }
        function add(i){ if(seq.indexOf(i)>=0||seq.length>=n) return; seq.push(i); SFX.play('tick'); draw(); }
        clr.onclick=()=>{ seq.pop(); draw(); };
        onKey=function(e){
            if(e.key==='Backspace'){ seq.pop(); draw(); e.preventDefault(); return; }
            if(e.key.length===1 && /[a-zA-Z]/.test(e.key)){
                const c=e.key.toUpperCase();
                for(let i=0;i<n;i++){ if(Q.L[i]===c && seq.indexOf(i)<0){ add(i); break; } }
            }
        };
        draw();
    }

    const isChoice = ['quiz','vf','img','pick'].indexOf(Q.t) >= 0;
    if(isChoice) buildChoice();
    else if(Q.t==='bubble') buildBubble();
    else if(Q.t==='arena') buildArena();
    else if(Q.t==='match') buildMatch();
    else if(Q.t==='order') buildOrder();
    else if(Q.t==='sort') buildSort();
    else if(Q.t==='num') buildNum();
    else if(Q.t==='word') buildWord();

    /* ---- teclado ---- */
    document.addEventListener('keydown',function(e){
        if(submitted) return;
        if(e.key==='Enter' && !btn.disabled){ e.preventDefault(); btn.click(); return; }
        if(onKey) onKey(e);
        if(isChoice || Q.t==='bubble'){
            const n=parseInt(e.key,10);
            if(n>=1 && n<=Q.o.length) choose(n-1);
            if(Q.t==='vf'){ const k=e.key.toLowerCase(); if(k==='v') choose(0); if(k==='f') choose(1); }
        }
    });

    /* ---- cronômetro + zoom da imagem ---- */
    function tick(){
        timer.textContent='00:'+String(Math.max(0,remaining)).padStart(2,'0');
        if(remaining<=10) timer.classList.add('warning');
        if(vis){ const z=1+Math.max(0,remaining-LIMIT*0.45)/(LIMIT*0.55)*0.9; vis.style.transform='scale('+z.toFixed(2)+')'; }
        if(remaining<=0 && !submitted){
            submitted=true;
            const hd=document.createElement('input'); hd.type='hidden'; hd.name='timed_out'; hd.value='1';
            form.appendChild(hd); form.submit(); return;
        }
        remaining--;
    }
    tick();
    const clock=setInterval(function(){ if(submitted){clearInterval(clock);return;} tick(); },1000);
    form.addEventListener('submit',function(){ submitted=true; });
})();
</script>

<?php elseif ($page === 'result' && $currentUser && !empty($lastResult)): ?>
<?php
$st = progressArea($progress[$username], $resultArea);
$idx = (int)$st['index'];
$finished = $idx >= QPER;
$nextUrl = (($_GET['mode'] ?? 'area') === 'all') ? '?page=play&mode=all' : '?page=play&area='.$resultArea;
$icon = $lastResult['correct'] ? '🎉' : ($lastResult['earned'] > 0 ? '👏' : '🧩');
$title = $lastResult['correct'] ? 'Mandou bem!' : ($lastResult['earned'] > 0 ? 'Quase lá!' : ($lastResult['late'] ? 'O tempo acabou!' : 'Continue tentando!'));
$stk = (int)($lastResult['streak'] ?? 0);
?>
<canvas id="cf" style="position:fixed;inset:0;pointer-events:none;z-index:50"></canvas>
<main class="game-layout">
    <div class="result-box">
        <div class="mini">
            <span class="walker" id="mw"><?=av($currentUser['avatar'])?></span>
            <div class="bar"></div>
        </div>
        <div class="result-icon"><?=$icon?></div>
        <h1><?=$title?></h1>
        <?php if ($stk >= 2): ?><div class="combo">🔥 Sequência de <?=$stk?> acertos<?=($lastResult['sb']>0)?' · +'.(int)$lastResult['sb'].' de bônus':''?></div><?php endif; ?>
        <div class="points-earned">+<?=number_format($lastResult['earned'])?> pontos</div>
        <div style="background:#f2f8f6;border-radius:15px;padding:17px;text-align:left;">
            <strong style="font-size:13px;">💡 Entenda a resposta</strong>
            <?php if (!empty($lastResult['ctext'])): ?><p style="font-size:13px;margin:8px 0 0;"><b>Resposta correta:</b> <?=h($lastResult['ctext'])?></p><?php endif; ?>
            <p style="font-size:13px;margin:8px 0 0;"><?=h($lastResult['explanation'])?></p>
        </div>
        <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:25px;">
            <a href="<?=h($nextUrl)?>" class="btn btn-primary"><?=$finished?'Continuar explorando':'Próxima pergunta →'?></a>
            <a href="?page=board" class="btn btn-outline">🏆 Tabuleiro</a>
            <a href="?page=dashboard" class="btn btn-outline">Voltar aos mundos</a>
        </div>
    </div>
</main>
<script>
(function(){
    var w=document.getElementById('mw'), from=<?=max(3,min(97,(($idx-1)/QPER)*100))?>, to=<?=max(3,min(97,($idx/QPER)*100))?>;
    w.style.left=from+'%'; setTimeout(function(){ w.style.left=to+'%'; },150);
    var ok=<?=json_encode((bool)$lastResult['correct'])?>, stk=<?=$stk?>;
    SFX.play(ok ? (stk>=3?'streak':'ok') : 'bad');
    if(ok){
        var c=document.getElementById('cf'), x=c.getContext('2d'); c.width=innerWidth; c.height=innerHeight;
        var cols=['#62ead1','#f4bd65','#a78bfa','#f28eae','#6aa6f0'], P=[];
        var N=stk>=3?220:120;
        for(var i=0;i<N;i++) P.push({x:innerWidth/2,y:innerHeight/3,vx:(Math.random()-.5)*14,vy:-Math.random()*13-3,s:5+Math.random()*6,c:cols[i%5],r:Math.random()*6});
        var f=0;(function loop(){ x.clearRect(0,0,c.width,c.height);
            P.forEach(function(p){p.vy+=.35;p.x+=p.vx;p.y+=p.vy;p.r+=.2;x.save();x.translate(p.x,p.y);x.rotate(p.r);x.fillStyle=p.c;x.fillRect(-p.s/2,-p.s/2,p.s,p.s*.6);x.restore();});
            if(++f<110) requestAnimationFrame(loop); else x.clearRect(0,0,c.width,c.height); })();
    }
})();
</script>

<?php elseif ($page === 'complete' && $currentUser): ?>
<main class="game-layout">
    <div class="result-box">
        <div class="result-icon">🏆</div>
        <h1>Você explorou todos os mundos!</h1>
        <p>Parabéns! Você concluiu os <?=$TOTALQ?> desafios do Hub Game.</p>
        <div class="points-earned"><?=number_format(totalScore($progress[$username]))?> / <?=number_format($MAXTOTAL,0,',','.')?> pontos</div>
        <a href="?page=board" class="btn btn-primary">Ver minha posição</a><br><br>
        <a href="?page=dashboard" class="btn btn-outline">Voltar ao início</a>
    </div>
</main>

<?php elseif ($page === 'board' && $currentUser): ?>
<?php $view = $_GET['view'] ?? 'total'; if ($view !== 'total' && !isset($areas[$view])) $view = 'total'; ?>
<main class="board-page">
    <div class="board-title">
        <h1>🏆 O grande tabuleiro</h1>
        <p>Quanto mais pontos, mais perto da chegada! Atualiza sozinho a cada 5 segundos.</p>
    </div>
    <div class="tabs" id="tabs">
        <button class="tab" data-v="total">🌌 Geral</button>
        <?php foreach ($areas as $k=>$a): ?><button class="tab" data-v="<?=h($k)?>"><?=h($a['icon'])?> <?=h($a['name'])?></button><?php endforeach; ?>
    </div>
    <div class="board-layout">
        <div class="map" id="map">
            <svg viewBox="0 0 800 420" preserveAspectRatio="none">
                <path d="M60,360 C220,385 230,230 380,250 S560,395 640,280 S690,110 740,70" fill="none" stroke="#e9d3a4" stroke-width="40" stroke-linecap="round"/>
                <path id="trail" d="M60,360 C220,385 230,230 380,250 S560,395 640,280 S690,110 740,70" fill="none" stroke="#fff" stroke-opacity=".75" stroke-width="3" stroke-dasharray="10 12" stroke-linecap="round"/>
            </svg>
            <div class="deco" style="top:6%;left:6%">🌳</div><div class="deco" style="top:8%;left:45%">🌲</div>
            <div class="deco" style="bottom:6%;left:40%">🌼</div><div class="deco" style="bottom:8%;right:6%">🌳</div>
            <div class="deco" style="top:40%;left:8%">🌲</div><div class="deco" style="top:12%;right:30%">🪨</div>
            <div class="flag" style="left:7.5%;top:92%">🚩<small>LARGADA</small></div>
            <div class="flag" style="left:92.5%;top:19%">🏁<small id="finishLbl">CHEGADA</small></div>
        </div>
        <aside class="ranking">
            <h3 id="rankTitle">🏅 Top 10</h3>
            <div id="rankList"><div class="empty-state">Carregando...</div></div>
            <div id="rankMe"></div>
            <p style="font-size:10px;color:#929d9e;margin-top:15px;" id="rankNote"></p>
        </aside>
    </div>
    <div style="text-align:center;margin-top:25px;"><a href="?page=dashboard" class="btn btn-primary">Voltar aos desafios</a></div>
</main>
<script>
(function(){
    const AV = <?=json_encode($AV_JS, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS)?>;
    const AREAS = <?=json_encode(array_map(function($a){return ['name'=>$a['name'],'icon'=>$a['icon']];}, $areas), JSON_UNESCAPED_UNICODE)?>;
    const MAXA = <?=(int)$MAXAREA?>, MAXT = <?=(int)$MAXTOTAL?>;
    let view = <?=json_encode($view)?>, data = null;
    const map=document.getElementById('map'), trail=document.getElementById('trail');
    const esc = s => String(s).replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const av = (k,c) => '<span class="'+c+'">'+(AV[k] ? AV[k] : esc(k))+'</span>';
    const score = (p) => view==='total' ? Object.values(p.s).reduce((a,b)=>a+b,0) : (p.s[view]||0);
    const maxPts = () => view==='total' ? MAXT : MAXA;

    function render(){
        if(!data) return;
        document.querySelectorAll('.tab').forEach(t=>t.classList.toggle('on', t.dataset.v===view));
        const max = maxPts();
        const list = data.players.map(p=>({u:p.u,a:p.a,sc:score(p),n:p.n}))
            .sort((a,b)=> b.sc-a.sc || a.u.localeCompare(b.u));
        const name = view==='total' ? 'Geral' : AREAS[view].name;
        document.getElementById('rankTitle').textContent = '🏅 Top 10 · ' + name;
        document.getElementById('finishLbl').textContent = 'CHEGADA · '+max;
        document.getElementById('rankNote').textContent = 'Chegada = pontuação máxima ('+max+' pts). Primeiro lugar = quem tem mais pontos.';

        const rl = document.getElementById('rankList');
        if(!list.length) rl.innerHTML='<div class="empty-state">Ainda não há jogadores.</div>';
        else rl.innerHTML = list.slice(0,10).map((r,i)=>
            '<div class="rank-item"><div class="rank-number">'+(i<3?['🥇','🥈','🥉'][i]:i+1)+'</div>'+av(r.a,'rank-av av')+
            '<div class="rank-name">'+esc(r.u)+(r.u===data.me?' <span style="color:#c2410c">(você)</span>':'')+'</div><div class="rank-score">'+r.sc+'</div></div>').join('');
        const myPos = list.findIndex(r=>r.u===data.me);
        document.getElementById('rankMe').innerHTML = (myPos>=10) ? '<div class="rank-me">Sua posição: '+(myPos+1)+'º com '+list[myPos].sc+' pts</div>' : '';

        map.querySelectorAll('.pl').forEach(e=>e.remove());
        const len = trail.getTotalLength(), groups = {};
        list.slice(0,60).forEach((p,i)=>{
            const ratio = Math.min(1, p.sc/max);
            const pt = trail.getPointAtLength(ratio*len);
            const g = Math.round(ratio*40); groups[g]=(groups[g]||0)+1;
            const k = groups[g]-1;
            const d = document.createElement('div');
            d.className='pl'+(p.u===data.me?' me':'');
            d.style.left=(pt.x/800*100)+'%'; d.style.top=(pt.y/420*100)+'%';
            d.style.marginTop=(-k*26)+'px'; d.style.marginLeft=((k%2)?14:0)+'px';
            d.title = (i+1)+'º · '+p.u;
            d.innerHTML = av(p.a,'pa av')+'<strong>'+esc(p.u)+'</strong><small>'+p.sc+' pts</small>';
            map.appendChild(d);
        });
    }

    function load(){
        fetch('?api=board',{cache:'no-store'}).then(r=>r.json()).then(j=>{ data=j; render(); }).catch(()=>{});
    }
    document.getElementById('tabs').addEventListener('click',e=>{
        const b=e.target.closest('.tab'); if(!b) return; view=b.dataset.v; render();
    });
    load(); setInterval(load,5000);
})();
</script>

<?php elseif ($page === 'admin' && $isAdmin): ?>
<main class="dashboard">
    <div class="welcome"><div><h1>🛠️ Painel do administrador</h1><p>Gerencie jogadores e progresso.</p></div></div>
    <table>
        <tr><th>Usuário</th><th>Personagem</th><th>Pontos</th><th>Respondidas</th><th>Ações</th></tr>
        <?php foreach ($users as $u): $pp = $progress[$u['username']] ?? []; ?>
        <tr>
            <td><?=h($u['username'])?> <?=($u['role']??'')==='admin'?'<span class="tag">ADMIN</span>':''?></td>
            <td style="width:60px"><div style="width:30px;height:36px"><?=av($u['avatar'])?></div></td>
            <td><?=totalScore($pp)?></td>
            <td><?=totalAnswered($pp)?> / <?=$TOTALQ?></td>
            <td>
                <?php if (($u['role'] ?? '') !== 'admin'): ?>
                <form method="POST" style="display:inline" onsubmit="return confirm('Confirmar?')">
                    <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
                    <input type="hidden" name="target" value="<?=h($u['username'])?>">
                    <button class="mini-btn" name="admin_action" value="reset">Zerar progresso</button>
                    <button class="mini-btn red" name="admin_action" value="delete">Excluir</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</main>

<?php endif; ?>

</body>
</html>