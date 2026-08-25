<?php
// alterna entre 4 ilustrações padrão de gato, de forma
// consistente por gato (o mesmo id sempre cai na mesma imagem)
function fotoPadrao($gato_id) {
    $opcoes = [
        'assets/img/gato-padrao-verde.svg',
        'assets/img/gato-padrao-bege.svg',
        'assets/img/gato-padrao-mostarda.svg',
        'assets/img/gato-padrao-vermelho.svg',
    ];

    return $opcoes[$gato_id % count($opcoes)];
}

// confirma que o gato tem uma foto salva E que o arquivo
// realmente existe no servidor (evita ícone de imagem quebrada
// se o arquivo foi apagado ou o upload falhou)
function temFotoValida($gato) {
    return !empty($gato['foto']) && file_exists($gato['foto']);
}