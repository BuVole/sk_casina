(function () {
    tinymce.create('tinymce.plugins.irp', {
        init: function (editor, url) {
            editor.addButton('irp_button', {
                text: 'IRP',
                icon: false,
                onclick: function () {
                    let timeout = null;

                    editor.windowManager.open({
                        title: 'Insert Related Post',
                        body: [
                            {
                                type: 'textbox',
                                name: 'search',
                                label: 'Vyhledávání',
                                value: '',
                                onkeyup: function (e) {
                                    const searchValue = e.target.value.trim();
                                    clearTimeout(timeout);

                                    timeout = setTimeout(() => {
                                        fetchPosts(searchValue);
                                    }, 300);
                                }
                            },
                            {
                                type: 'container',
                                html: '<div id="irp-search-results" style="max-height: 200px; overflow-y: auto; margin-top: 10px; border: 1px solid #ddd; padding: 10px; position:relative; z-index: 10; background: white;">Načítání...</div>'
                            }
                        ],
                        onpostrender: function () {
                            fetchPosts('');
                        }
                    });

                    function fetchPosts(query) {
                        const resultsContainer = document.getElementById('irp-search-results');
                        if (!resultsContainer) return;

                        resultsContainer.innerHTML = '<p>Načítání...</p>';

                        let apiPath = `/wp/v2/posts?per_page=5`;
                        if (query) {
                            apiPath = `/wp/v2/posts?search=${encodeURIComponent(query)}&per_page=10`;
                        }

                        wp.apiFetch({ path: apiPath })
                            .then(posts => {
                                resultsContainer.innerHTML = '';

                                if (posts.length === 0) {
                                    resultsContainer.innerHTML = '<p>Žádný výsledek.</p>';
                                    return;
                                }

                                posts.forEach(post => {
                                    const button = document.createElement('button');
                                    button.innerHTML = post.title.rendered;
                                    button.style.display = 'block';
                                    button.style.margin = '5px 0';
                                    button.style.padding = '5px';
                                    button.style.cursor = 'pointer';

                                    button.onclick = function () {
                                        editor.insertContent('[irp posts="' + post.id + '"]');
                                        editor.windowManager.close();
                                    };

                                    resultsContainer.appendChild(button);
                                });
                            })
                            .catch(error => {
                                resultsContainer.innerHTML = '<p>Chyba při načítání příspěvků.</p>';
                                console.error("Error fetching posts: ", error);
                            });
                    }
                }
            });
        }
    });

    tinymce.PluginManager.add('irp', tinymce.plugins.irp);
})();
