import { createVuetify } from 'vuetify';
import 'vuetify/styles';
import { aliases, mdi } from 'vuetify/iconsets/mdi';

const sharedColors = {
    error: '#e53935',
    info: '#1e88e5',
    success: '#43a047',
    warning: '#fb8c00',
    background: '#f5f5f5',
    surface: '#ffffff',
};

const customTheme = {
    dark: false,
    colors: { ...sharedColors, primary: '#1e88e5', secondary: '#26a69a', accent: '#7c4dff' },
};

export default createVuetify({
    icons: {
        defaultSet: 'mdi',
        aliases,
        sets: {
            mdi,
        },
    },
    theme: {
        defaultTheme: 'custom',
        themes: {
            custom: customTheme,
            ocean: {
                dark: false,
                colors: { ...sharedColors, primary: '#1e88e5', secondary: '#26a69a', accent: '#7c4dff' },
            },
            forest: {
                dark: false,
                colors: { ...sharedColors, primary: '#2e7d32', secondary: '#558b2f', accent: '#00897b' },
            },
            violet: {
                dark: false,
                colors: { ...sharedColors, primary: '#6a1b9a', secondary: '#8e24aa', accent: '#3949ab' },
            },
            sunset: {
                dark: false,
                colors: { ...sharedColors, primary: '#ef6c00', secondary: '#d84315', accent: '#c2185b' },
            },
        },
    },
    defaults: {
        VBtn: {
            variant: 'flat',
        },
        VCard: {
            rounded: 'lg',
        },
    },
});
