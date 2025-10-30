<?php
/**
 * Plugin Name: WhatsApp Flutuante
 * Description: Adiciona um ícone flutuante do WhatsApp ao site com opções de posição, ícone e páginas de exibição.
 * Version: 2.0
 * Author: Luiz Gustavo
 * 
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Adiciona o menu no painel
add_action('admin_menu', function() {
    add_menu_page(
        'WhatsApp Flutuante',
        'WhatsApp Flutuante',
        'manage_options',
        'wa-flutuante',
        'wa_flutuante_config_page',
        'dashicons-whatsapp',
        90
    );
});

// Registra as configurações
add_action('admin_init', function() {
    register_setting('wa-flutuante-settings-group', 'wa_numero');
    register_setting('wa-flutuante-settings-group', 'wa_mensagem');
    register_setting('wa-flutuante-settings-group', 'wa_posicao');
    register_setting('wa-flutuante-settings-group', 'wa_icone_url');
    register_setting('wa-flutuante-settings-group', 'wa_paginas');
});

// Página de configurações
function wa_flutuante_config_page() {
?>
<div class="wrap">
    <h1>Configurações do WhatsApp Flutuante</h1>
    <form method="post" action="options.php">
        <?php
        settings_fields('wa-flutuante-settings-group');
        do_settings_sections('wa-flutuante-settings-group');
        ?>

        <table class="form-table">
            <tr valign="top">
                <th scope="row">Número do WhatsApp:</th>
                <td><input type="text" name="wa_numero" value="<?php echo esc_attr(get_option('wa_numero')); ?>" placeholder="Ex: 5562999999999" style="width: 300px;"></td>
            </tr>

            <tr valign="top">
                <th scope="row">Mensagem Padrão:</th>
                <td><textarea name="wa_mensagem" rows="3" cols="50"><?php echo esc_textarea(get_option('wa_mensagem')); ?></textarea></td>
            </tr>

            <tr valign="top">
                <th scope="row">Posição do Botão:</th>
                <td>
                    <select name="wa_posicao">
                        <?php 
                        $posicao = get_option('wa_posicao', 'bottom-right');
                        $opcoes = [
                            'bottom-right' => 'Inferior Direita',
                            'bottom-left'  => 'Inferior Esquerda',
                            'top-right'    => 'Superior Direita',
                            'top-left'     => 'Superior Esquerda',
                        ];
                        foreach ($opcoes as $valor => $label) {
                            echo '<option value="'.esc_attr($valor).'" '.selected($posicao, $valor, false).'>'.$label.'</option>';
                        }
                        ?>
                    </select>
                </td>
            </tr>

            <tr valign="top">
                <th scope="row">URL do Ícone:</th>
                <td>
                    <input type="text" name="wa_icone_url" id="wa_icone_url" value="<?php echo esc_attr(get_option('wa_icone_url')); ?>" style="width: 60%;">
                    <button type="button" class="button" id="upload_wa_icon">Enviar Ícone</button>
                    <p class="description">Envie ou cole a URL de um ícone personalizado. Caso vazio, será usado o ícone padrão.</p>
                </td>
            </tr>

            <tr valign="top">
                <th scope="row">Exibir em:</th>
                <td>
                    <?php $paginas = get_option('wa_paginas', 'todas'); ?>
                    <select name="wa_paginas">
                        <option value="todas" <?php selected($paginas, 'todas'); ?>>Todas as páginas</option>
                        <option value="home" <?php selected($paginas, 'home'); ?>>Apenas na página inicial</option>
                        <option value="personalizado" <?php selected($paginas, 'personalizado'); ?>>IDs personalizados (separados por vírgula)</option>
                    </select><br><br>
                    <input type="text" name="wa_paginas_ids" placeholder="Ex: 2,15,33" value="<?php echo esc_attr(get_option('wa_paginas_ids')); ?>" style="width:300px;">
                </td>
            </tr>
        </table>

        <?php submit_button(); ?>
    </form>
</div>

<script>
jQuery(document).ready(function($){
    $('#upload_wa_icon').on('click', function(e){
        e.preventDefault();
        var custom_uploader = wp.media({
            title: 'Selecionar Ícone do WhatsApp',
            button: { text: 'Usar este ícone' },
            multiple: false
        }).on('select', function() {
            var attachment = custom_uploader.state().get('selection').first().toJSON();
            $('#wa_icone_url').val(attachment.url);
        }).open();
    });
});
</script>
<?php
}

// Exibe o ícone no front-end
add_action('wp_footer', function() {
    $numero = get_option('wa_numero');
    $mensagem = urlencode(get_option('wa_mensagem'));
    $icone = get_option('wa_icone_url') ?: 'https://web.whatsapp.com/img/favicon/1x/favicon.png';
    $posicao = get_option('wa_posicao', 'bottom-right');
    $paginas = get_option('wa_paginas', 'todas');
    $ids_custom = array_map('trim', explode(',', get_option('wa_paginas_ids', '')));

    if ( ! $numero ) return;

    // Condição de exibição
    if ($paginas === 'home' && !is_front_page()) return;
    if ($paginas === 'personalizado' && !in_array(get_the_ID(), $ids_custom)) return;

    // CSS dinâmico
    $pos_css = [
        'bottom-right' => 'bottom:20px; right:20px;',
        'bottom-left'  => 'bottom:20px; left:20px;',
        'top-right'    => 'top:20px; right:20px;',
        'top-left'     => 'top:20px; left:20px;',
    ];
    $style = $pos_css[$posicao] ?? $pos_css['bottom-right'];

    echo '
    <style>
        .wa-flutuante {
            position: fixed;
            '.$style.'
            z-index: 9999;
        }
        .wa-flutuante img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            transition: transform 0.3s;
        }
        .wa-flutuante img:hover {
            transform: scale(1.1);
        }
    </style>
    <div class="wa-flutuante">
        <a href="https://api.whatsapp.com/send?phone='.esc_attr($numero).'&text='.$mensagem.'" target="_blank">
            <img src="'.esc_url($icone).'" alt="WhatsApp">
        </a>
    </div>';
});
