'use strict';

(function (window) {
    function assert(condition, message) {
        if (!condition) {
            throw new Error(
                `Phase 5.15 failed: ${message}`
            );
        }
    }

    function logSuccess(message) {
        console.log(
            `%cPASS%c ${message}`,
            'font-weight: bold;',
            ''
        );
    }

    function logSection(message) {
        console.log(
            `\n%c${message}%c`,
            'font-weight: bold;',
            ''
        );
    }

    function getViewportWidth() {
        return window.innerWidth ||
            document.documentElement.clientWidth;
    }

    function testDocumentStructure() {
        logSection(
            'Phase 5.15 — Responsive Smoke Test'
        );

        assert(
            document.documentElement,
            'HTML document is not available.'
        );

        assert(
            document.body,
            'Document body is not available.'
        );

        assert(
            document.querySelector('header'),
            'Application header is not rendered.'
        );

        assert(
            document.querySelector('main'),
            'Application main content is not rendered.'
        );

        assert(
            document.querySelector('footer'),
            'Application footer is not rendered.'
        );

        logSuccess(
            'Application layout structure is rendered.'
        );
    }

    function testResponsiveContainers() {
        const $ = window.jQuery;

        assert(
            typeof $ === 'function',
            'jQuery is not available.'
        );

        const $content = $('.app-content').first();

        assert(
            $content.length > 0,
            'Responsive application content container is missing.'
        );

        const width = getViewportWidth();

        assert(
            $content[0].getBoundingClientRect().width <=
                width + 1,
            'Application content exceeds the viewport width.'
        );

        logSuccess(
            'Application content fits within the viewport.'
        );
    }

    function testNavigation() {
        const $ = window.jQuery;

        const $navbar = $('.navbar').first();

        assert(
            $navbar.length > 0,
            'Main navigation is missing.'
        );

        const $toggler = $navbar.find(
            '.navbar-toggler'
        ).first();

        assert(
            $toggler.length > 0,
            'Responsive navigation toggle is missing.'
        );

        const target = $toggler.attr(
            'data-bs-target'
        );

        assert(
            target,
            'Responsive navigation toggle has no target.'
        );

        assert(
            document.querySelector(target),
            'Responsive navigation target does not exist.'
        );

        logSuccess(
            'Responsive navigation structure is valid.'
        );
    }

    function testOverflow() {
        const documentWidth =
            document.documentElement.scrollWidth;

        const viewportWidth =
            getViewportWidth();

        assert(
            documentWidth <= viewportWidth + 1,
            `Page has unexpected horizontal overflow ` +
            `(${documentWidth}px > ${viewportWidth}px).`
        );

        logSuccess(
            'Page has no unexpected horizontal overflow.'
        );
    }

    function testBootstrap() {
        assert(
            window.bootstrap,
            'Bootstrap JavaScript is not available.'
        );

        logSuccess(
            'Bootstrap JavaScript is available.'
        );
    }

    function testFrontendComponents() {
        const components =
            window.App &&
            window.App.Components;

        assert(
            components,
            'App.Components is not available.'
        );

        const requiredComponents = [
            'Alert',
            'Loading',
            'Form',
            'Modal',
            'Table',
            'Pagination'
        ];

        requiredComponents.forEach(
            function (componentName) {
                assert(
                    components[componentName],
                    `App.Components.${componentName} is missing.`
                );
            }
        );

        logSuccess(
            'Reusable frontend components are loaded.'
        );
    }

    function run() {
        testDocumentStructure();
        testResponsiveContainers();
        testNavigation();
        testOverflow();
        testBootstrap();
        testFrontendComponents();

        console.log(
            `\n%cPhase 5.15 PASSED%c ` +
            `(${getViewportWidth()}px viewport)`,
            'font-weight: bold; font-size: 14px;',
            ''
        );

        return true;
    }

    window.App = window.App || {};
    window.App.Tests = window.App.Tests || {};

    window.App.Tests.Phase515 = {
        run: run
    };
})(window);