// eslint-disable-next-line import/no-extraneous-dependencies
import wordpress from '@wordpress/eslint-plugin';

export default [
	...wordpress.configs.recommended,
	{
		files: [
			'**/*.js',
			'**/js/**.min.js',
			'node_modules/**/*.js',
			'build/**/*.js',
			'vendor/**/*.js',
			'**/Gruntfile.js',
			'!**/src/**/*.js',
		],

		rules: {
			'import/no-unresolved': [
				'error',
				{
					ignore: ['^@wordpress/'],
				},
			],
		},

		languageOptions: {
			globals: {
				wp: true,
				wpApiSettings: true,
				window: true,
				document: true,
				jQuery: true,
				avatarPrivacy: true,
				Cookies: true,
			},
		},
		settings: {
			react: {
				pragma: 'wp',
			},
		},
	},
];
