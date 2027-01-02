{{--
    Where the bundle never arrives, or arrives cut short on a weak connection, the page would show
    nothing where the booking goes. A bundle that ran has replaced the mount's noscript child, so a
    mount still holding it a moment after the script settled has no flow: the script is asked for
    twice more under another address, past a broken copy a cache may hold, and then the sentence
    stands with a link that loads the page again. Written in the plain script every browser the
    bundle supports reads, since it stands in for it.
--}}
        <div class="hosted-lost" hidden><p>{{ __('pages.lost.text') }}</p><a href="">{{ __('pages.lost.again') }}</a></div>
        <script>
            (function () {
                var lost = document.currentScript.previousElementSibling;
                var script = lost.previousElementSibling;
                var mount = script.previousElementSibling;
                var tries = 1;

                function settled() {
                    setTimeout(function () {
                        if (!mount.querySelector('noscript')) {
                            return;
                        }

                        if (tries === 3) {
                            lost.setAttribute('role', 'alert');
                            lost.hidden = false;

                            return;
                        }

                        tries += 1;
                        var next = document.createElement('script');
                        next.src = script.src + '?again=' + Date.now();
                        next.onload = next.onerror = settled;
                        document.head.appendChild(next);
                    }, 1000);
                }

                script.onload = script.onerror = settled;
                lost.querySelector('a').onclick = function (event) {
                    event.preventDefault();
                    location.reload();
                };
            })();
        </script>
