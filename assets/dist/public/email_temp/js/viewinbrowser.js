/**
     * Dynamic Iframe Resizer
     * Adjusts the height of the iframe to fit the email content perfectly,
     * preventing double scrollbars and layout issues.
     */
    (function() {
        const iframe = document.getElementById('ccsp-email-render-frame');
        if (!iframe) return;

        // Function to resize iframe
        function resizeIframe() {
            try {
                // Get the document inside the iframe
                const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                
                // Get the height of the content
                const height = iframeDoc.documentElement.scrollHeight || iframeDoc.body.scrollHeight;
                
                // Set the iframe height. We add a small buffer to prevent scroll jitter.
                if (height > 0) {
                    iframe.style.height = (height + 20) + 'px';
                    iframe.style.minHeight = 'unset';
                }
            } catch (e) {
                // Security errors can happen if protocols differ, though unlikely with srcdoc
                console.warn('Could not resize iframe:', e);
            }
        }

        // Resize on load
        iframe.addEventListener('load', resizeIframe);

        // Fallback: sometimes load fires before rendering is complete on heavy emails.
        // We also observe for content changes if the email has lazy-loaded images.
        if (window.MutationObserver) {
            setTimeout(function() {
                try {
                    const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                    const target = iframeDoc.body;
                    
                    const observer = new MutationObserver(function(mutations) {
                        resizeIframe();
                    });
                    
                    observer.observe(target, {
                        childList: true,
                        subtree: true,
                        attributes: true
                    });
                } catch(e) {}
            }, 500);
        }
    })();
