<?php
/**
 * Plugin Name: Conference Abstract Platform
 * Description: Embeds your conference abstract management platform via a simple shortcode.
 * Version:     1.0.0
 * Author:      Your Organisation
 * License:     GPL2
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Security: prevent direct access

/**
 * Shortcode: [conference_platform]
 *
 * Usage examples:
 *   [conference_platform]
 *   [conference_platform url="https://yourapp.vercel.app" height="900"]
 *   [conference_platform url="https://yourapp.vercel.app" height="1000" title="Submit Your Abstract"]
 *
 * Attributes:
 *   url    - URL of your hosted platform (default: set CONFERENCE_PLATFORM_URL constant below)
 *   height - iframe height in pixels (default: 900)
 *   title  - accessible title for the iframe (default: "Conference Abstract Platform")
 */

// ── Set your platform URL here (or pass it via the shortcode attribute) ──────
if ( ! defined( 'CONFERENCE_PLATFORM_URL' ) ) {
    define( 'CONFERENCE_PLATFORM_URL', 'https://YOUR-APP-URL-HERE.vercel.app' );
}

function conference_platform_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'url'    => CONFERENCE_PLATFORM_URL,
            'height' => '900',
            'title'  => 'Conference Abstract Platform',
        ),
        $atts,
        'conference_platform'
    );

    // Sanitise inputs
    $url    = esc_url( $atts['url'] );
    $height = absint( $atts['height'] );
    $title  = esc_attr( $atts['title'] );

    if ( empty( $url ) || $url === 'https://YOUR-APP-URL-HERE.vercel.app' ) {
        if ( current_user_can( 'manage_options' ) ) {
            return '<p style="color:#c00;border:1px solid #c00;padding:12px;border-radius:6px"><strong>Conference Platform:</strong> Please set your platform URL in the plugin file or use the <code>url</code> shortcode attribute.</p>';
        }
        return '';
    }

    // Responsive wrapper — full width, height set by attribute
    $output  = '<div class="conference-platform-wrap" style="width:100%;overflow:hidden;border-radius:8px;border:1px solid #e0ddd8;">';
    $output .= sprintf(
        '<iframe src="%s" title="%s" width="100%%" height="%d" frameborder="0" allowfullscreen loading="lazy" style="display:block;border:none;width:100%%;height:%dpx;"></iframe>',
        $url, $title, $height, $height
    );
    $output .= '</div>';

    // Auto-resize script — adjusts iframe height based on content
    $output .= "
    <script>
    (function() {
        var iframe = document.querySelector('.conference-platform-wrap iframe');
        if (!iframe) return;
        window.addEventListener('message', function(e) {
            if (e.source !== iframe.contentWindow) return;
            if (e.data && e.data.type === 'conf-platform-height') {
                iframe.style.height = (e.data.height + 40) + 'px';
            }
        });
    })();
    </script>";

    return $output;
}
add_shortcode( 'conference_platform', 'conference_platform_shortcode' );


/**
 * Optional: Add a simple settings page under Settings > Conference Platform
 * so non-technical admins can set the URL without editing PHP.
 */
function conference_platform_settings_page() {
    add_options_page(
        'Conference Platform Settings',
        'Conference Platform',
        'manage_options',
        'conference-platform',
        'conference_platform_render_settings'
    );
}
add_action( 'admin_menu', 'conference_platform_settings_page' );

function conference_platform_render_settings() {
    if ( isset( $_POST['conf_platform_nonce'] ) && wp_verify_nonce( $_POST['conf_platform_nonce'], 'conf_platform_save' ) ) {
        update_option( 'conf_platform_url', esc_url_raw( $_POST['conf_platform_url'] ) );
        update_option( 'conf_platform_height', absint( $_POST['conf_platform_height'] ) );
        echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
    }
    $saved_url    = get_option( 'conf_platform_url', CONFERENCE_PLATFORM_URL );
    $saved_height = get_option( 'conf_platform_height', 900 );
    ?>
    <div class="wrap">
        <h1>Conference Abstract Platform Settings</h1>
        <p>Enter the URL of your hosted conference platform. Then embed it on any page with:</p>
        <code style="display:inline-block;background:#f0ede8;padding:6px 12px;border-radius:4px;margin-bottom:1.5rem">[conference_platform]</code>

        <form method="post">
            <?php wp_nonce_field( 'conf_platform_save', 'conf_platform_nonce' ); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="conf_platform_url">Platform URL</label></th>
                    <td>
                        <input type="url" id="conf_platform_url" name="conf_platform_url"
                               value="<?php echo esc_attr( $saved_url ); ?>"
                               class="regular-text" placeholder="https://yourapp.vercel.app">
                        <p class="description">The full URL of your deployed conference platform (e.g. on Vercel, Netlify, or your own server).</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="conf_platform_height">Default height (px)</label></th>
                    <td>
                        <input type="number" id="conf_platform_height" name="conf_platform_height"
                               value="<?php echo esc_attr( $saved_height ); ?>"
                               class="small-text" min="400" max="3000">
                        <p class="description">Height of the embedded iframe in pixels. 900–1200 works well for most pages.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button( 'Save settings' ); ?>
        </form>

        <hr>
        <h2>Shortcode options</h2>
        <table class="widefat" style="max-width:600px">
            <thead><tr><th>Attribute</th><th>Default</th><th>Description</th></tr></thead>
            <tbody>
                <tr><td><code>url</code></td><td>Settings value</td><td>Override the platform URL for this embed</td></tr>
                <tr><td><code>height</code></td><td><?php echo esc_html($saved_height); ?></td><td>iframe height in pixels</td></tr>
                <tr><td><code>title</code></td><td>Conference Abstract Platform</td><td>Accessible title (for screen readers)</td></tr>
            </tbody>
        </table>

        <h2 style="margin-top:1.5rem">Deployment guide</h2>
        <ol style="max-width:600px;line-height:1.8">
            <li>Go to <a href="https://github.com/new" target="_blank">github.com/new</a> and create a free repository</li>
            <li>Upload <code>index.html</code> to the repository</li>
            <li>Go to <strong>Settings → Pages</strong> in your repo, set source to <em>main branch / root</em></li>
            <li>GitHub will give you a free URL like <code>https://yourname.github.io/repo-name</code></li>
            <li>Paste that URL into the field above and save</li>
            <li>Add <code>[conference_platform]</code> to any WordPress page</li>
        </ol>
    </div>
    <?php
}
