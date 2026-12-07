<?php

use Lauzis\WpPackages\I18n\Language;
use Lauzis\WpPackages\Testing\LanguageFixture as F;
use LonsdaLightForm\Locale;
use LonsdaLightForm\Strings;
use LonsdaLightForm\Translations;
use PHPUnit\Framework\TestCase;

/**
 * A form's wording, the auto reply's language and the list of languages, the
 * same with WPML, with Polylang or with neither.
 * Run per translation plugin: LANG_BACKEND=wpml|polylang|none.
 */
class LanguageTest extends TestCase {

	private string $backend;

	protected function setUp(): void {
		$GLOBALS['__llf_test_locale']  = array( 'lv' );
		$GLOBALS['__llf_test_gettext'] = array();

		F::reset(
			array(
				'lv' => array( 'locale' => 'lv', 'name' => 'Latviešu' ),
				'en' => array( 'locale' => 'en_US', 'name' => 'English' ),
				'ru' => array( 'locale' => 'ru_RU', 'name' => 'Русский' ),
			),
			'lv'
		);

		$this->backend = getenv( 'LANG_BACKEND' ) ?: 'none';
	}

	private function multilingual(): bool {
		return 'none' !== $this->backend;
	}

	public function test_a_label_is_translated_by_the_translation_plugin(): void {
		F::string_translation( 'Vārds', array( 'en' => 'Name', 'ru' => 'Имя' ) );
		F::$current = 'ru';

		$this->assertSame( $this->multilingual() ? 'Имя' : 'Vārds', Strings::get( 'Vārds', 'field_name' ) );
	}

	public function test_the_files_fill_in_what_the_plugin_has_no_translation_for(): void {
		F::$current = 'en';
		$GLOBALS['__llf_test_locale'][] = 'en_US';
		$GLOBALS['__llf_test_gettext']['en_US']['field_email'] = 'E-mail';

		$this->assertSame( 'E-mail', Strings::get( 'E-pasts', 'field_email' ) );
	}

	public function test_the_plugin_wins_over_the_files(): void {
		F::string_translation( 'Vārds', array( 'en' => 'Name' ) );
		F::$current = 'en';
		$GLOBALS['__llf_test_locale'][] = 'en_US';
		$GLOBALS['__llf_test_gettext']['en_US']['field_name'] = 'Your name';

		$this->assertSame( $this->multilingual() ? 'Name' : 'Your name', Strings::get( 'Vārds', 'field_name' ) );
	}

	public function test_a_saved_form_registers_its_wording(): void {
		Strings::register(
			array(
				'fields' => array(
					array( 'translation_key' => 'field_name', 'label' => 'Vārds' ),
				),
				'submit_key'   => 'submit',
				'submit_label' => 'Sūtīt',
			),
			'Kontakti'
		);

		$registered = F::$registered[ Strings::CONTEXT . '|field_name' ] ?? null;

		$this->assertSame(
			$this->multilingual() ? array( 'context' => Strings::CONTEXT, 'name' => 'field_name', 'value' => 'Vārds' ) : null,
			$registered
		);
		$this->assertSame( $this->multilingual() ? 'Sūtīt' : null, F::$registered[ Strings::CONTEXT . '|submit' ]['value'] ?? null );
	}

	public function test_the_auto_reply_is_written_in_the_visitors_language(): void {
		F::string_translation( 'Paldies!', array( 'ru' => 'Спасибо!' ) );

		$this->assertTrue( Locale::switchTo( 'ru_RU', 'ru' ) );

		try {
			$this->assertSame( $this->multilingual() ? 'ru' : 'ru', Language::current() );
			$this->assertSame( $this->multilingual() ? 'Спасибо!' : 'Paldies!', Strings::get( 'Paldies!', 'success' ) );
		} finally {
			Locale::restore();
		}

		$this->assertSame( 'lv', Language::current() );
		$this->assertSame( 'lv', determine_locale() );
	}

	public function test_switches_nest(): void {
		Locale::switchTo( 'ru_RU', 'ru' );
		Locale::switchTo( 'en_US', 'en' );

		$this->assertSame( 'en', Language::current() );

		Locale::restore();
		$this->assertSame( 'ru', Language::current() );

		Locale::restore();
		$this->assertSame( 'lv', Language::current() );
	}

	public function test_no_switch_to_the_language_already_in_use(): void {
		$this->assertFalse( Locale::switchTo( 'lv', 'lv' ) );
	}

	public function test_the_language_list_comes_from_the_translation_plugin(): void {
		$method = new ReflectionMethod( Translations::class, 'fromTranslationPlugin' );

		$this->assertSame(
			$this->multilingual()
				? array(
					'lv'    => 'Latviešu (lv)',
					'en_US' => 'English (en_US)',
					'ru_RU' => 'Русский (ru_RU)',
				)
				: array(),
			$method->invoke( null )
		);
	}

	public function test_polylangs_strings_screen_gets_every_form(): void {
		$GLOBALS['wpdb'] = new class() {
			public $prefix = 'wp_';

			public function get_results( $query, $output ) {
				return array(
					array(
						'title'    => 'Kontakti',
						'settings' => json_encode( array( 'fields' => array( array( 'translation_key' => 'field_phone', 'label' => 'Tālrunis' ) ) ) ),
					),
				);
			}
		};
		$_GET['page'] = 'mlang_strings';

		try {
			Strings::registerForPolylangScreen();
		} finally {
			unset( $_GET['page'] );
		}

		$this->assertSame(
			'polylang' === $this->backend ? 'Tālrunis' : null,
			F::$registered[ Strings::CONTEXT . '|field_phone' ]['value'] ?? null,
			'Only Polylang needs it; WPML keeps what a save registered.'
		);
	}
}
