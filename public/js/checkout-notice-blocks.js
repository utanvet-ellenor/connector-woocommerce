(function() {
    'use strict';

    var element = window.wp.element;

    function CheckoutNotice() {
        // The shared PHP template escapes all content before it reaches this component.
        return element.createElement('div', {
            dangerouslySetInnerHTML: {
                __html: window.uvbCheckoutNoticeBlock.markup
            }
        });
    }

    window.wc.blocksCheckout.registerCheckoutBlock({
        metadata: {
            name: 'uvb/checkout-notice',
            parent: [window.uvbCheckoutNoticeBlock.parent],
            attributes: {
                lock: {
                    type: 'object',
                    default: {
                        remove: true,
                        move: true
                    }
                }
            }
        },
        component: CheckoutNotice
    });
})();
