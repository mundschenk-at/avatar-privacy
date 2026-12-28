<?php
/**
 * This file is part of Avatar Privacy.
 *
 * Copyright 2018-2026 Peter Putzer.
 *
 * This program is free software; you can redistribute it and/or
 * modify it under the terms of the GNU General Public License
 * as published by the Free Software Foundation; either version 2
 * of the License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
 *
 *  ***
 *
 * @package mundschenk-at/avatar-privacy/tests
 * @license http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace Avatar_Privacy\Tests\Avatar_Privacy\Components;

use Brain\Monkey\Actions;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;

use Mockery as m;

use Mundschenk\PHPUnit_Cross_Version\TestCase;

use Avatar_Privacy\Components\Comments;

use Avatar_Privacy\Factory;
use Avatar_Privacy\Core\Comment_Author_Fields;
use Avatar_Privacy\Tools\Template;

use COOKIEPATH;
use COOKIE_DOMAIN;

/**
 * Avatar_Privacy\Components\Comments unit test.
 *
 * @coversDefaultClass \Avatar_Privacy\Components\Comments
 * @usesDefaultClass \Avatar_Privacy\Components\Comments
 *
 * @uses ::__construct
 */
class Comments_Test extends TestCase {

	/**
	 * The system-under-test.
	 *
	 * @var Comments&m\MockInterface
	 */
	private $sut;

	/**
	 * Required helper object.
	 *
	 * @var Comment_Author_Fields&m\MockInterface
	 */
	private $comment_author;

	/**
	 * The Template alias mock.
	 *
	 * @var Template&m\MockInterface
	 */
	private $template;

	/**
	 * Sets up the fixture, for example, opens a network connection.
	 * This method is called before a test is executed.
	 *
	 * @since 2.3.3 Renamed to `set_up`.
	 */
	protected function set_up() {
		parent::set_up();

		// Mock required helpers.
		$this->comment_author = m::mock( Comment_Author_Fields::class );
		$this->template       = m::mock( Template::class );

		$this->sut = m::mock( Comments::class, [ $this->comment_author, $this->template ] )->makePartial()->shouldAllowMockingProtectedMethods();
	}

	/**
	 * Tests ::__construct.
	 *
	 * @covers ::__construct
	 */
	public function test_constructor() {
		$mock = m::mock( Comments::class )->makePartial();

		$mock->__construct( $this->comment_author, $this->template );

		$this->assert_attribute_same( $this->comment_author, 'comment_author', $mock );
		$this->assert_attribute_same( $this->template, 'template', $mock );
	}

	/**
	 * Tests ::run.
	 *
	 * @covers ::run
	 */
	public function test_run() {
		Actions\expectAdded( 'init' )->once()->with( [ $this->sut, 'init' ] );

		$this->assertNull( $this->sut->run() );
	}

	/**
	 * Tests ::init.
	 *
	 * @covers ::init
	 */
	public function test_init() {
		Filters\expectAdded( 'comment_form_fields' )->once()->with( [ $this->sut, 'comment_form_fields' ] );
		Actions\expectAdded( 'comment_post' )->once()->with( [ $this->sut, 'comment_post' ], 10, 2 );

		Functions\expect( 'has_action' )->once()->with( 'set_comment_cookies', 'wp_set_comment_cookies' )->andReturn( true );
		Actions\expectAdded( 'set_comment_cookies' )->once()->with( [ $this->sut, 'set_comment_cookies' ], 10, 3 );

		$this->assertNull( $this->sut->init() );
	}

	/**
	 * Tests ::comment_form_fields.
	 *
	 * @covers ::comment_form_fields
	 */
	public function test_comment_form_fields() {
		// Input parameters.
		$fields = [
			'name'  => '<name markup>',
			'email' => '<email markup>',
		];

		// Expected results.
		$expected_order1 = [ 'name', 'use_gravatar', 'email' ];
		$expected_order3 = [ 'use_gravatar', 'name', 'email' ];

		Functions\expect( 'is_user_logged_in' )->times( 3 )->andReturn( false );

		$this->sut->shouldReceive( 'get_gravatar_checkbox_markup' )->times( 3 )->andReturn( 'USE_GRAVATAR_MARKUP' );
		$this->sut->shouldReceive( 'get_position' )->times( 3 )->with( $fields )->andReturn( [ 'before', 'email' ], [ 'after', 'name' ], [ 'before', 'name' ] );

		Filters\expectApplied( 'avatar_privacy_use_gravatar_position' )->times( 3 )->with( m::type( 'array' ) );

		$result1 = $this->sut->comment_form_fields( $fields );
		$result2 = $this->sut->comment_form_fields( $fields );
		$result3 = $this->sut->comment_form_fields( $fields );

		$this->assertCount( 3, $result1 );
		$this->assertCount( 3, $result3 );
		$this->assertSame( $result1, $result2 );
		$this->assertNotSame( $result1, $result3 );

		$this->assertSame( $expected_order1, \array_keys( $result1 ) );
		$this->assertSame( $expected_order3, \array_keys( $result3 ) );
	}

	/**
	 * Tests ::comment_form_fields.
	 *
	 * @covers ::comment_form_fields
	 *
	 * @uses ::get_gravatar_checkbox
	 */
	public function test_comment_form_fields_logged_in() {
		// Input parameters.
		$fields = [
			'name'  => '<name markup>',
			'email' => '<email markup>',
		];

		Functions\expect( 'is_user_logged_in' )->once()->andReturn( true );

		$this->sut->shouldReceive( 'get_gravatar_checkbox_markup' )->never();
		$this->sut->shouldReceive( 'get_position' )->never();

		Filters\expectApplied( 'avatar_privacy_use_gravatar_position' )->never();

		$this->assertSame( $fields, $this->sut->comment_form_fields( $fields ) );
	}

	/**
	 * Tests ::comment_form_fields.
	 *
	 * @covers ::comment_form_fields
	 *
	 * @uses ::get_gravatar_checkbox
	 */
	public function test_comment_form_fields_use_gravatar_field_exists() {
		// Input parameters.
		$fields = [
			'name'         => '<name markup>',
			'email'        => '<email markup>',
			'use_gravatar' => '<gravatar markup>',
		];

		Functions\expect( 'is_user_logged_in' )->once()->andReturn( false );

		$this->sut->shouldReceive( 'get_gravatar_checkbox_markup' )->never();
		$this->sut->shouldReceive( 'get_position' )->never();

		Filters\expectApplied( 'avatar_privacy_use_gravatar_position' )->never();

		$this->assertSame( $fields, $this->sut->comment_form_fields( $fields ) );
	}

	/**
	 * Tests ::comment_form_fields.
	 *
	 * @covers ::comment_form_fields
	 *
	 * @uses ::get_gravatar_checkbox
	 */
	public function test_comment_form_fields_invalid_field() {
		// Input parameters.
		$fields = [
			'name'  => '<name markup>',
			'email' => '<email markup>',
		];

		// Expected results.
		$expected_order = [ 'name', 'email', 'use_gravatar' ];

		Functions\expect( 'is_user_logged_in' )->once()->andReturn( false );

		$this->sut->shouldReceive( 'get_gravatar_checkbox_markup' )->once()->andReturn( 'USE_GRAVATAR_MARKUP' );
		$this->sut->shouldReceive( 'get_position' )->once()->with( $fields )->andReturn( [ 'before', 'foobar' ] );

		Filters\expectApplied( 'avatar_privacy_use_gravatar_position' )->once()->with( m::type( 'array' ) );

		$this->assertSame( $expected_order, \array_keys( $this->sut->comment_form_fields( $fields ) ) );
	}

	/**
	 * Provides data for testing get_position.
	 *
	 * @return array
	 */
	public function provide_get_position_data() {
		return [
			[
				[
					'name'    => '<name markup>',
					'email'   => '<email markup>',
					'url'     => '<url markup>',
					'cookies' => '<cookie checkbox markup>',
				],
				'before',
				'cookies',
			],
			[
				[
					'name'    => '<name markup>',
					'email'   => '<email markup>',
					'url'     => '<url markup>',
				],
				'after',
				'url',
			],
			[
				[
					'name'    => '<name markup>',
					'email'   => '<email markup>',
				],
				'after',
				'email',
			],
			[
				[
					'name' => '<name markup>',
					'foo'  => '<foo markup>',
					'bar'  => '<bar markup>',
				],
				'after',
				'bar',
			],
		];
	}

	/**
	 * Tests ::get_position.
	 *
	 * @covers ::get_position
	 *
	 * @dataProvider provide_get_position_data
	 *
	 * @param  string[] $fields          The comment fields markup.
	 * @param  string   $before_or_after Expected result (either 'before' or 'after').
	 * @param  string   $insert_position Expected result ($fields index).
	 */
	public function test_get_position( $fields, $before_or_after, $insert_position ) {
		$this->assertSame( [ $before_or_after, $insert_position ], $this->sut->get_position( $fields ) );
	}

	/**
	 * Tests ::get_gravatar_checkbox.
	 *
	 * @covers ::get_gravatar_checkbox
	 *
	 * @uses Avatar_Privacy\Factory::get
	 */
	public function test_get_gravatar_checkbox() {
		$result  = 'USE_GRAVATAR_MARKUP';
		$factory = m::mock( Factory::class );

		$this->set_static_value( Factory::class, 'factory', $factory );

		$factory->shouldReceive( 'create' )->once()->with( Comments::class )->andReturn( $this->sut );
		$this->sut->shouldReceive( 'get_gravatar_checkbox_markup' )->once()->andReturn( $result );

		$this->assertSame( $result, Comments::get_gravatar_checkbox() );
	}

	/**
	 * Returns data for testing get_gravatar_checkbox_markup.
	 *
	 * @return array
	 */
	public function provide_get_gravatar_checkbox_markup(): array {
		return [
			'gravatar checked'      => [ true ],
			'gravartar not checked' => [ false ],
		];
	}

	/**
	 * Tests ::get_gravatar_checkbox_markup.
	 *
	 * @dataProvider provide_get_gravatar_checkbox_markup
	 *
	 * @covers ::get_gravatar_checkbox_markup
	 *
	 * @param bool $is_checked The checkbox value.
	 */
	public function test_get_gravatar_checkbox_markup( bool $is_checked ) {
		// Parameters.
		$partial = '/a/fake/partial.php';

		// Intermediate and result data.
		$result = 'USE_GRAVATAR_MARKUP';

		$this->sut->shouldReceive( 'is_gravatar_prechecked' )->once()->andReturn( $is_checked );

		$this->template->shouldReceive( 'get_partial' )->once()->with( $partial, m::on( function ( $args ) use ( $is_checked ) {
			return (
				isset( $args['template'] ) && $args['template'] === $this->template &&
				isset( $args['is_checked'] ) && $args['is_checked'] === $is_checked
			);
		} ) )->andReturn( $result );

		$this->assertSame( $result, $this->sut->get_gravatar_checkbox_markup( $partial ) );
	}

	/**
	 * Provides data for testing is_gravatar_prechecked.
	 *
	 * @return bool
	 */
	public function provide_is_gravatar_prechecked_data() {
		return [
			[ 'true', '0', true ],
			[ '', '0', false ],
			[ null, '0', false ],
			[ null, null, false ],
			[ null, '1', true ],
		];
	}

	/**
	 * Tests ::is_gravatar_prechecked.
	 *
	 * @covers ::is_gravatar_prechecked
	 *
	 * @dataProvider provide_is_gravatar_prechecked_data
	 *
	 * @param  mixed|null $field  The checkbox form field value (or null if it
	 *                            should not be set).
	 * @param  mixed|null $cookie The cookie value (or null if it should not be set).
	 * @param  bool       $result The expected result.
	 */
	public function test_is_gravatar_prechecked( $field, $cookie, $result ) {
		// Set up request data.
		global $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( null === $field ) {
			$_POST = [];
		} else {
			$_POST = [ Comments::CHECKBOX_FIELD_NAME => $field ];
		}
		global $_COOKIE;
		if ( null === $cookie ) {
			$_COOKIE = [];
		} else {
			$_COOKIE = [ Comments::COOKIE_PREFIX . \COOKIEHASH => $cookie ];
		}

		$this->assertSame( $result, $this->sut->is_gravatar_prechecked() );
	}

	/**
	 * Tests ::comment_post.
	 *
	 * @covers ::comment_post
	 */
	public function test_comment_post() {
		// Input parameters.
		$comment_id       = 777;
		$comment_approved = 1;

		// Calculated.
		$email                         = 'foo@bar.org';
		$comment                       = m::mock( 'WP_Comment' );
		$comment->comment_type         = 'comment';
		$comment->comment_author_email = $email;

		// Set up request data.
		global $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_POST = [ Comments::CHECKBOX_FIELD_NAME => 'true' ];

		Functions\expect( 'get_comment' )->once()->with( $comment_id )->andReturn( $comment );
		Functions\expect( 'get_user_by' )->once()->with( 'email', $email )->andReturn( false );

		$this->comment_author->shouldReceive( 'update_gravatar_use' )->once()->with( $email, $comment_id, true );

		$this->assertNull( $this->sut->comment_post( $comment_id, $comment_approved ) );
	}

	/**
	 * Tests ::comment_post with the default comment_type as the empty string.
	 *
	 * @covers ::comment_post
	 */
	public function test_comment_post_pre_wp55() {
		// Input parameters.
		$comment_id       = 777;
		$comment_approved = 1;

		// Calculated.
		$email                         = 'foo@bar.org';
		$comment                       = m::mock( 'WP_Comment' );
		$comment->comment_type         = '';
		$comment->comment_author_email = $email;

		// Set up request data.
		global $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_POST = [ Comments::CHECKBOX_FIELD_NAME => 'true' ];

		Functions\expect( 'get_comment' )->once()->with( $comment_id )->andReturn( $comment );
		Functions\expect( 'get_user_by' )->once()->with( 'email', $email )->andReturn( false );

		$this->comment_author->shouldReceive( 'update_gravatar_use' )->once()->with( $email, $comment_id, true );

		$this->assertNull( $this->sut->comment_post( $comment_id, $comment_approved ) );
	}

	/**
	 * Tests ::comment_post.
	 *
	 * @covers ::comment_post
	 */
	public function test_comment_post_spam() {
		// Input parameters.
		$comment_id       = 777;
		$comment_approved = 'spam';

		// Set up request data.
		global $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_POST = [ Comments::CHECKBOX_FIELD_NAME => 'true' ];

		Functions\expect( 'get_comment' )->never();
		Functions\expect( 'get_user_by' )->never();

		$this->comment_author->shouldReceive( 'update_gravatar_use' )->never();

		$this->assertNull( $this->sut->comment_post( $comment_id, $comment_approved ) );
	}

	/**
	 * Tests ::comment_post.
	 *
	 * @covers ::comment_post
	 */
	public function test_comment_post_no_email() {
		// Input parameters.
		$comment_id       = 777;
		$comment_approved = 1;

		// Calculated.
		$email                         = '';
		$comment                       = m::mock( 'WP_Comment' );
		$comment->comment_type         = '';
		$comment->comment_author_email = $email;

		// Set up request data.
		global $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_POST = [ Comments::CHECKBOX_FIELD_NAME => 'true' ];

		Functions\expect( 'get_comment' )->once()->with( $comment_id )->andReturn( $comment );
		Functions\expect( 'get_user_by' )->never();

		$this->comment_author->shouldReceive( 'update_gravatar_use' )->never();

		$this->assertNull( $this->sut->comment_post( $comment_id, $comment_approved ) );
	}

	/**
	 * Tests ::comment_post.
	 *
	 * @covers ::comment_post
	 */
	public function test_comment_post_pingback() {
		// Input parameters.
		$comment_id       = 777;
		$comment_approved = 1;

		// Calculated.
		$email                         = 'foo@bar.org';
		$comment                       = m::mock( 'WP_Comment' );
		$comment->comment_type         = 'pingback';
		$comment->comment_author_email = $email;

		// Set up request data.
		global $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_POST = [ Comments::CHECKBOX_FIELD_NAME => 'true' ];

		Functions\expect( 'get_comment' )->once()->with( $comment_id )->andReturn( $comment );
		Functions\expect( 'get_user_by' )->never();

		$this->comment_author->shouldReceive( 'update_gravatar_use' )->never();

		$this->assertNull( $this->sut->comment_post( $comment_id, $comment_approved ) );
	}

	/**
	 * Tests ::comment_post.
	 *
	 * @covers ::comment_post
	 */
	public function test_comment_post_registered_user() {
		// Input parameters.
		$comment_id       = 777;
		$comment_approved = 1;

		// Calculated.
		$email                         = 'foo@bar.org';
		$comment                       = m::mock( 'WP_Comment' );
		$comment->comment_type         = '';
		$comment->comment_author_email = $email;

		// Set up request data.
		global $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_POST = [ Comments::CHECKBOX_FIELD_NAME => 'true' ];

		Functions\expect( 'get_comment' )->once()->with( $comment_id )->andReturn( $comment );
		Functions\expect( 'get_user_by' )->once()->with( 'email', $email )->andReturn( m::mock( 'WP_User' ) );

		$this->comment_author->shouldReceive( 'update_gravatar_use' )->never();

		$this->assertNull( $this->sut->comment_post( $comment_id, $comment_approved ) );
	}

	/**
	 * Tests ::set_comment_cookies.
	 *
	 * @covers ::set_comment_cookies
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @requires extension xdebug
	 */
	public function test_set_comment_cookies() {
		$comment                       = m::mock( 'WP_Comment' );
		$comment->comment_author_email = 'foo@bar.org';
		$user                          = m::mock( 'WP_User' );
		$consent                       = true;

		// Calculated.
		$use_gravatar    = true;
		$filter_lifetime = 1000;
		$home_url        = 'https://some.blog';

		$user->shouldReceive( 'exists' )->once()->andReturn( false );

		$this->comment_author->shouldReceive( 'allows_gravatar_use' )->once()->with( $comment->comment_author_email )->andReturn( $use_gravatar );

		Filters\expectApplied( 'comment_cookie_lifetime' )->once()->with( 30000000 )->andReturn( $filter_lifetime );
		Functions\expect( 'home_url' )->once()->andReturn( $home_url );
		Functions\expect( 'wp_parse_url' )->once()->with( $home_url, PHP_URL_SCHEME )->andReturnUsing( 'parse_url' );

		$this->assertNull( $this->sut->set_comment_cookies( $comment, $user, $consent ) );

		$headers = \xdebug_get_headers();
		$regex   = '/Set\-Cookie: comment_use_gravatar_somehash\=' . (int) $use_gravatar . '; expires\=[^;]+; Max\-Age\=' . $filter_lifetime . '; path\=' . \preg_quote( COOKIEPATH, '/' ) . '; domain=' . \preg_quote( COOKIE_DOMAIN, '/' ) . '/';

		$this->assert_matches_regular_expression( $regex, $headers[0] );
	}

	/**
	 * Tests ::set_comment_cookies.
	 *
	 * @covers ::set_comment_cookies
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @requires extension xdebug
	 */
	public function test_set_comment_cookies_no_consent() {
		$comment = m::mock( 'WP_Comment' );
		$user    = m::mock( 'WP_User' );
		$consent = false;

		$user->shouldReceive( 'exists' )->once()->andReturn( false );

		Filters\expectApplied( 'comment_cookie_lifetime' )->never();

		$this->assertNull( $this->sut->set_comment_cookies( $comment, $user, $consent ) );

		$headers = \xdebug_get_headers();
		$regex   = '/Set\-Cookie: comment_use_gravatar_somehash\=deleted; expires\=[^;]+; Max\-Age\=0; path\=' . \preg_quote( COOKIEPATH, '/' ) . '; domain=' . \preg_quote( COOKIE_DOMAIN, '/' ) . '/';

		if ( \version_compare( PHP_VERSION, '7.0.0', '<' ) ) {
			// Workaround PHP bug #72071:
			// A bug in setcookie allows negative Max-Age values.
			$regex = \str_replace( 'Max\-Age\=0;', 'Max\-Age\=\-31536000;', $regex );
		}

		// Cookie is "unset".
		$this->assert_matches_regular_expression( $regex, $headers[0] );
	}

	/**
	 * Tests ::set_comment_cookies.
	 *
	 * @covers ::set_comment_cookies
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @requires extension xdebug
	 */
	public function test_set_comment_cookies_user_exists() {
		$comment = m::mock( 'WP_Comment' );
		$user    = m::mock( 'WP_User' );
		$consent = false;

		$user->shouldReceive( 'exists' )->once()->andReturn( true );

		Filters\expectApplied( 'comment_cookie_lifetime' )->never();

		$this->assertNull( $this->sut->set_comment_cookies( $comment, $user, $consent ) );

		// No cookies set.
		$this->assertEmpty( \xdebug_get_headers() );
	}
}
