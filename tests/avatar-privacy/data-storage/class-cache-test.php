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

namespace Avatar_Privacy\Tests\Avatar_Privacy\Data_Storage;

use Brain\Monkey\Actions;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;

use Mockery as m;

use Mundschenk\PHPUnit_Cross_Version\TestCase;

use Avatar_Privacy\Data_Storage\Cache;

/**
 * Avatar_Privacy\Data_Storage\Cache unit test.
 *
 * @coversDefaultClass \Avatar_Privacy\Data_Storage\Cache
 * @usesDefaultClass \Avatar_Privacy\Data_Storage\Cache
 */
class Cache_Test extends TestCase {

	/**
	 * Sets up the fixture, for example, opens a network connection.
	 * This method is called before a test is executed.
	 *
	 * @since 2.3.3 Renamed to `set_up`.
	 */
	protected function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
	}

	/**
	 * Tests ::__construct.
	 *
	 * @covers ::__construct
	 */
	public function test_constructor() {
		$cache = m::mock( Cache::class )->makePartial()->shouldAllowMockingProtectedMethods();

		Functions\expect( 'wp_cache_get' )->once()->andReturn( false );
		$cache->shouldReceive( 'invalidate' )->once();

		$cache->__construct();

		$this->assert_attribute_same( Cache::PREFIX, 'prefix', $cache );
		$this->assert_attribute_same( Cache::GROUP, 'group', $cache );
	}
}
