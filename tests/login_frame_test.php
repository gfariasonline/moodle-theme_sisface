<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace theme_sisface;

use theme_sisface\local\login_frame;

/**
 * Tests for the login frame of theme_sisface.
 *
 * @package    theme_sisface
 * @author     Thiago Serrao
 * @copyright  2026 GFARIAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_sisface\local\login_frame
 * @covers     \theme_sisface\output\core_renderer
 */
final class login_frame_test extends \advanced_testcase {
    /**
     * Forces the theme with the login layout and returns its renderer.
     *
     * @return \theme_sisface\output\core_renderer
     */
    private function get_renderer(): \theme_sisface\output\core_renderer {
        global $PAGE;
        // A fresh page every time: one page prints its head only once, and a second render on the same page makes
        // Moodle complain that the header is already printed.
        $PAGE = new \moodle_page();
        $PAGE->set_url('/login/index.php');
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_title('Log in to the site');
        $PAGE->set_course(get_site());
        $PAGE->set_pagelayout('login');
        $PAGE->force_theme('sisface');
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(\theme_sisface\output\core_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * Stores a file in a theme file area and records it in the setting of the same name.
     *
     * @param string $area File area and setting name.
     * @param string $filename File name.
     */
    private function store(string $area, string $filename): void {
        $file = get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_sisface',
            'filearea' => $area,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $filename,
        ], 'image-bytes');
        set_config($area, $file->get_filepath() . $file->get_filename(), 'theme_sisface');
    }

    /**
     * Context for the current renderer and page type, read from the settings saved so far.
     *
     * @param string $pagetype Page type.
     * @return array
     */
    private function frame(string $pagetype = 'login-index'): array {
        $renderer = $this->get_renderer();
        return login_frame::context(\theme_config::load('sisface'), $renderer, $pagetype);
    }

    /**
     * Only the three known models are accepted, everything else becomes the centre one.
     */
    public function test_variant(): void {
        $this->assertSame(['centre', 'left', 'split'], login_frame::VARIANTS);
        $this->assertSame('left', login_frame::variant('left'));
        $this->assertSame('split', login_frame::variant('split'));
        $this->assertSame('centre', login_frame::variant(''));
        $this->assertSame('centre', login_frame::variant(null));
        $this->assertSame('centre', login_frame::variant('x'));
        $this->assertSame('centre', login_frame::variant(['left']));
    }

    /**
     * The model comes from the setting, defaults to the centre one and survives a bad value.
     */
    public function test_variant_from_setting(): void {
        $this->resetAfterTest();
        $this->assertSame('centre', $this->frame()['variant']);
        set_config('loginvariant', 'split', 'theme_sisface');
        $this->assertSame('split', $this->frame()['variant']);
        set_config('loginvariant', '<b>', 'theme_sisface');
        $this->assertSame('centre', $this->frame()['variant']);
    }

    /**
     * The logo is the uploaded one, then the site logo, then the placeholder of the theme.
     */
    public function test_logo_order(): void {
        $this->resetAfterTest();
        $renderer = $this->get_renderer();
        $url = (string) $renderer->login_logo_url();
        $this->assertStringContainsString('theme_sisface', $url);
        $this->assertStringEndsWith('/logo', $url);
        $this->assertSame($url, $this->frame()['logourl']);

        set_config('logo', '/sitelogo.png', 'core_admin');
        $url = (string) $this->get_renderer()->login_logo_url();
        $this->assertStringContainsString('/core_admin/logo/', $url);
        $this->assertSame($url, $this->frame()['logourl']);

        $this->store('loginlogo', 'mine.png');
        $url = (string) $this->get_renderer()->login_logo_url();
        $this->assertStringContainsString('/theme_sisface/loginlogo/', $url);
        $this->assertStringEndsWith('/mine.png', $url);
        $this->assertSame($url, $this->frame()['logourl']);
    }

    /**
     * The native login templates print the site logo themselves, so the renderer hides it on the login layout only.
     */
    public function test_get_logo_url_is_hidden_on_login_layout(): void {
        global $PAGE;
        $this->resetAfterTest();
        set_config('logo', '/sitelogo.png', 'core_admin');
        $renderer = $this->get_renderer();
        $this->assertNull($renderer->get_logo_url());
        $this->assertNotEmpty($renderer->login_logo_url());

        $PAGE->set_pagelayout('standard');
        $this->assertNotEmpty($renderer->get_logo_url());
    }

    /**
     * Each model has its own uploaded background, otherwise the SVG of the theme is used.
     */
    public function test_background(): void {
        $this->resetAfterTest();
        foreach (login_frame::VARIANTS as $variant) {
            set_config('loginvariant', $variant, 'theme_sisface');
            $this->assertStringContainsString('login_' . $variant, $this->frame()['backgroundurl']);
        }

        set_config('loginvariant', 'left', 'theme_sisface');
        $this->store('loginbg_left', 'field.jpg');
        $url = $this->frame()['backgroundurl'];
        $this->assertStringContainsString('/theme_sisface/loginbg_left/', $url);
        $this->assertStringEndsWith('/field.jpg', $url);

        // The image of another model is not used.
        set_config('loginvariant', 'split', 'theme_sisface');
        $this->assertStringContainsString('login_split', $this->frame()['backgroundurl']);
    }

    /**
     * The background colour is validated and falls back to the default.
     */
    public function test_background_colour(): void {
        $this->resetAfterTest();
        $this->assertSame('#a6cbf7', $this->frame()['bgcolor']);
        set_config('loginbgcolor', '#123456', 'theme_sisface');
        $this->assertSame('#123456', $this->frame()['bgcolor']);
        set_config('loginbgcolor', 'red;}body{display:none', 'theme_sisface');
        $this->assertSame('#a6cbf7', $this->frame()['bgcolor']);
    }

    /**
     * Instructions are formatted, hidden on the sign up page, and flagged as already native on the login form.
     */
    public function test_instructions(): void {
        $this->resetAfterTest();
        $this->assertSame('', $this->frame()['instructions']);

        set_config('auth_instructions', "Use your <b>school</b> account\n<script>x</script>");
        $frame = $this->frame('login-index');
        $this->assertStringContainsString('<b>school</b>', $frame['instructions']);
        $this->assertStringNotContainsString('<script', $frame['instructions']);

        $this->assertSame('', $this->frame('login-signup')['instructions']);
        // Every other kind of page gets them, whatever its page type.
        foreach (['login-forgot_password', 'r', 'admin-tool-mfa-auth', 'login-index'] as $pagetype) {
            $this->assertNotSame('', $this->frame($pagetype)['instructions'], $pagetype);
        }
    }

    /**
     * A background address cannot leave the url() or the style attribute it is printed in.
     */
    public function test_css_url(): void {
        $this->assertSame('url("https://x.test/a.png")', login_frame::css_url('https://x.test/a.png'));
        $css = login_frame::css_url('//x.test/a");color:red;x:url(\'b.png');
        $this->assertSame(1, preg_match('/^url\("[^"\'();\\\\\s]*"\)$/', $css));
    }

    /**
     * The recovery title and the sign up flag depend on the page type.
     */
    public function test_page_flags(): void {
        $this->resetAfterTest();
        $login = $this->frame('login-index');
        $this->assertSame('', $login['recoverytitle']);
        $this->assertFalse($login['issignup']);

        $this->assertSame(get_string('passwordforgotten'), $this->frame('login-forgot_password')['recoverytitle']);

        // The frame prints one title: visible on the recovery page, hidden from sight everywhere else.
        $other = $this->frame('login-index');
        $this->assertSame('', $other['recoverytitle']);
        $this->assertNotSame('', $other['hiddentitle']);
        $recovery = $this->frame('login-forgot_password');
        $this->assertNotSame('', $recovery['recoverytitle']);
        $this->assertSame('', $recovery['hiddentitle']);

        $signup = $this->frame('login-signup');
        $this->assertTrue($signup['issignup']);
        $this->assertSame('', $signup['recoverytitle']);
    }

    /**
     * The site name is plain text for the template to escape.
     */
    public function test_sitename(): void {
        global $SITE;
        $this->resetAfterTest();
        $SITE->fullname = 'Escola <i>Azul</i> & Cia';
        $this->assertSame('Escola Azul & Cia', $this->frame()['sitename']);
    }

    /**
     * The final strip shows on the login layout whatever the footer layouts say, and not at all without text.
     */
    public function test_login_strip(): void {
        $this->resetAfterTest();
        $renderer = $this->get_renderer();
        set_config('footersitename', 0, 'theme_sisface');
        // Without a text only the line of the theme's author is left.
        $empty = $renderer->login_strip();
        $this->assertStringContainsString('sf-footer-author', $empty);
        $this->assertStringNotContainsString('sf-footer-bottom', $empty);

        set_config('bottombartext', 'Made <b>here</b> & there', 'theme_sisface');
        set_config('footerlayouts', 'standard', 'theme_sisface');
        $html = $renderer->login_strip();
        $this->assertStringContainsString('sf-footer-bottom', $html);
        $this->assertStringContainsString('Made here &amp; there', $html);
        $this->assertStringNotContainsString('sf-footer-main', $html);
        $this->assertNull($renderer->sisface_footer());
    }

    /**
     * Renders the whole frame around a content, the way the layout and the page script do together.
     *
     * @param string $pagetype Page type.
     * @param string $content Native content, put where the layout leaves the main content token.
     * @return string HTML.
     */
    private function render_frame(string $pagetype, string $content): string {
        $renderer = $this->get_renderer();
        $frame = login_frame::context(\theme_config::load('sisface'), $renderer, $pagetype);
        $html = $renderer->render_from_template('theme_sisface/login', $frame + [
            'output' => $renderer,
            'bodyattributes' => $renderer->body_attributes(),
            'strip' => $renderer->login_strip(),
        ]);
        $count = 0;
        $html = preg_replace('~\[MAIN CONTENT GOES HERE[^\]]*\]~', str_replace('\\', '\\\\', $content), $html, 1, $count);
        $this->assertSame(1, $count);
        return $html;
    }

    /**
     * Rendering the frame gives one main landmark, one logo and the region ids Moodle scripts rely on.
     */
    public function test_template(): void {
        $this->resetAfterTest();
        set_config('logo', '/sitelogo.png', 'core_admin');
        set_config('loginvariant', 'split', 'theme_sisface');
        set_config('auth_instructions', 'Hello');
        $html = $this->render_frame('login-index', '<h1>Native</h1>');
        $this->assertStringContainsString('sf-login-split', $html);
        $this->assertStringContainsString('id="region-main"', $html);
        $this->assertSame(1, substr_count($html, 'class="sf-login-logo"'));
        $this->assertStringNotContainsString('login-layout-left', $html);
        $this->assertSame(1, substr_count($html, 'role="main"'));
        $this->assertSame(1, substr_count($html, 'Hello'));
    }

    /**
     * The native login form keeps its own d-lg-none copy of the instructions; the stylesheet hides it. Whatever the
     * kind of page, the frame prints exactly one copy of its own, never hidden by a utility class.
     */
    public function test_instructions_once_on_every_kind_of_page(): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('auth_instructions', 'Use the school account');
        $CFG->auth_instructions = 'Use the school account';
        $renderer = $this->get_renderer();
        $login = $renderer->render_from_template('core/loginform', [
            'showloginform' => true,
            'hasauthinstructions' => true,
            'instructions' => 'Use the school account',
            'loginurl' => 'https://example.com/login/index.php',
            'sitename' => 'Site',
            'cansignup' => true,
            'signupurl' => 'https://example.com/login/signup.php',
            'forgotpasswordurl' => 'https://example.com/login/forgot_password.php',
        ]);
        $pages = [
            'login-index' => $login,
            'r' => $login,
            'login-forgot_password' => '<h2>Search</h2>',
            'admin-tool-mfa-auth' => '<h1>Verify</h1>',
            'login-index-loggedin' => '<p>You are logged in</p>',
        ];
        foreach ($pages as $pagetype => $content) {
            $html = $this->render_frame($pagetype, $content);
            $this->assertSame(1, substr_count($html, 'class="sf-login-instructions small"'), $pagetype);
            // The text appears in the frame copy and, on the login form only, in the native d-lg-none copy that the
            // stylesheet hides. Any other count would be a duplicate the visitor can see.
            $this->assertSame($content === $login ? 2 : 1, substr_count($html, 'Use the school account'), $pagetype);
            if ($content === $login) {
                $this->assertMatchesRegularExpression('~<div class="d-lg-none[^"]*">\s*Use the school account~', $html);
            }
            // The frame's own title is there once; the stylesheet hides it when the content brings an h1.
            $this->assertSame(1, substr_count($html, 'sf-login-title'), $pagetype);
        }
        $signup = $this->render_frame('login-signup', '<h1>New account</h1>');
        $this->assertStringNotContainsString('sf-login-instructions', $signup);
    }
}
