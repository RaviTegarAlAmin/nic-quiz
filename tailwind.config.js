import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                // B2 Tinta (resources/css/tokens.css): font-ui
                ui: ['"Instrument Sans Variable"', '"Instrument Sans"', '"Segoe UI"', 'system-ui', '-apple-system', '"Helvetica Neue"', 'Arial', 'sans-serif'],
            },

            // B2 Tinta type scale (docs/mockups/option-b2-tinta.html). Size only: line height comes
            // from the page (1.5) or a leading-* class, as with the mockup. Tailwind's own sm, lg, xl
            // and 2xl stay in use for 14, 18, 20 and 24px.
            fontSize: {
                caption: '12.5px', // tags, table heads, meta under a name
                meta: '13px', // help text, small labels, card footers
                small: '13.5px', // small buttons, alerts, pagination
                control: '14.5px', // buttons, tabs
                body: '15px', // body text, inputs
                lead: '17px', // answer options, scores
                question: '19px', // question text
                title: '28px', // page title
                display: '40px', // countdown
                figure: '46px', // stat numbers
                clock: '52px', // exam timer
            },

            // B2 Tinta tokens, values live in resources/css/tokens.css.
            borderWidth: {
                line: 'var(--line-width)',
                'line-thin': 'var(--line-thin-width)',
            },
            borderRadius: {
                ui: 'var(--r)',
            },
            boxShadow: {
                offset: 'var(--shadow)',
            },

            colors: {
                // B2 Tinta tokens (resources/css/tokens.css). The mockup's "none" status is "idle"
                // here, because bg-none, outline-none, border-none and shadow-none are taken.
                ground: 'var(--ground)',
                sheet: 'var(--sheet)',
                head: 'var(--head)',
                ink: {
                    DEFAULT: 'var(--ink)',
                    2: 'var(--ink-2)',
                },
                rule: {
                    DEFAULT: 'var(--rule)',
                    soft: 'var(--rule-soft)',
                },
                indigo: {
                    DEFAULT: 'var(--indigo)',
                    press: 'var(--indigo-press)',
                    text: 'var(--indigo-text)',
                },
                tint: {
                    DEFAULT: 'var(--tint)',
                    2: 'var(--tint-2)',
                },
                ok: {
                    DEFAULT: 'var(--ok)',
                    bg: 'var(--ok-bg)',
                },
                warn: {
                    DEFAULT: 'var(--warn)',
                    bg: 'var(--warn-bg)',
                },
                bad: {
                    DEFAULT: 'var(--bad)',
                    bg: 'var(--bad-bg)',
                },
                idle: {
                    DEFAULT: 'var(--none)',
                    bg: 'var(--none-bg)',
                },

                // Old palettes, still used by existing pages.
                primary: {
                    100: '#FFFFFC', // Very light cream
                    200: '#FCFCF7', // Slightly off-white
                    300: '#FAF9F0', // Soft neutral
                    400: '#F7F6E9', // Warmer neutral
                    500: '#F4F1DE', // Base: quarter Spanish white
                    600: '#DBD4B4', // Muted sand
                    700: '#B8AA7D', // Faded olive
                    800: '#948051', // Earthy tone
                    900: '#6E562D', // Deep khaki
                },
                secondary: {
                    50: '#F6F0FC',
                    100: '#EDE1FA',
                    200: '#D1B8F5',
                    300: '#AF8EED',
                    400: '#6546E0',
                    500: '#1003D4',
                    600: '#0F02BF',
                    700: '#0C029E',
                    800: '#080180',
                    900: '#05005E',
                    950: '#03003D',
                },
                danger: {
                    50: '#FCF9F5',
                    100: '#FCF6ED',
                    200: '#F7E7D5',
                    300: '#F2D4BB',
                    400: '#EBAA8A',
                    500: '#E07A5F',
                    600: '#C9664D',
                    700: '#A84934',
                    800: '#873322',
                    900: '#662013',
                    950: '#421008',
                },
                warning: {
                    50: '#FFFEFA',
                    100: '#FFFDF5',
                    200: '#FCF7E3',
                    300: '#FAEFD2',
                    400: '#F7DFB0',
                    500: '#F2CC8F',
                    600: '#DBB074',
                    700: '#B58650',
                    800: '#916233',
                    900: '#6E421E',
                    950: '#47240C',
                },
                success: {
                    50: '#FAFCFC',
                    100: '#F0F7F5',
                    200: '#DDEDE8',
                    300: '#C8E0D8',
                    400: '#A1C9B9',
                    500: '#81B29A',
                    600: '#68A184',
                    700: '#488563',
                    800: '#2E6B47',
                    900: '#194F2D',
                    950: '#0B3318',
                },
            }
        },
    },
    plugins: [],
};
