/**
 * Comportamentos do tema: menu no celular, pontos do carrossel do topo,
 * arrastar as vitrines com o mouse e o botão de voltar ao topo.
 */
(function () {
    'use strict';

    /* menu no celular: tela cheia, com sanfona nos itens que têm painel */
    var botao = document.querySelector('.menu-botao');
    var menu = document.getElementById('menu-principal');
    var fechar = document.querySelector('.menu-fechar');

    if (botao && menu) {
        var mostrar = function (aberto) {
            menu.classList.toggle('aberto', aberto);
            document.body.classList.toggle('menu-aberto', aberto);
            botao.setAttribute('aria-expanded', aberto ? 'true' : 'false');

            if (aberto && fechar) {
                fechar.focus();
            } else {
                botao.focus();
            }
        };

        botao.addEventListener('click', function () {
            mostrar(!menu.classList.contains('aberto'));
        });

        if (fechar) {
            fechar.addEventListener('click', function () {
                mostrar(false);
            });
        }

        document.addEventListener('keydown', function (evento) {
            if (evento.key === 'Escape' && menu.classList.contains('aberto')) {
                mostrar(false);
            }
        });

        // no celular, tocar no item com painel abre e fecha a sanfona
        menu.addEventListener('click', function (evento) {
            if (window.innerWidth > 920) {
                return;
            }

            var link = evento.target.closest('.menu > li > a');

            if (!link) {
                return;
            }

            var item = link.parentElement;

            if (!item.querySelector('.sub-menu')) {
                return;
            }

            evento.preventDefault();
            item.classList.toggle('aberto');
        });
    }

    /* pontos do carrossel de capas do topo */
    document.querySelectorAll('[data-carrossel]').forEach(function (carrossel) {
        var trilho = carrossel.querySelector('[data-carrossel-trilho]');
        var pontos = carrossel.querySelector('[data-carrossel-pontos]');

        if (!trilho || !pontos) {
            return;
        }

        var itens = Array.prototype.slice.call(trilho.children);
        var porPagina = Math.max(1, Math.round(trilho.clientWidth / (itens[0] ? itens[0].offsetWidth + 22 : 1)));
        var paginas = Math.ceil(itens.length / porPagina);

        if (paginas < 2) {
            return;
        }

        for (var i = 0; i < paginas; i++) {
            var ponto = document.createElement('button');
            ponto.type = 'button';
            ponto.setAttribute('aria-label', 'Ir para a página ' + (i + 1));
            ponto.setAttribute('aria-current', i === 0 ? 'true' : 'false');
            ponto.dataset.pagina = String(i);
            pontos.appendChild(ponto);
        }

        pontos.addEventListener('click', function (evento) {
            var alvo = evento.target.closest('button');

            if (!alvo) {
                return;
            }

            trilho.scrollTo({
                left: Number(alvo.dataset.pagina) * trilho.clientWidth,
                behavior: 'smooth'
            });
        });

        trilho.addEventListener('scroll', function () {
            var atual = Math.round(trilho.scrollLeft / trilho.clientWidth);

            pontos.querySelectorAll('button').forEach(function (ponto, indice) {
                ponto.setAttribute('aria-current', indice === atual ? 'true' : 'false');
            });
        }, { passive: true });
    });

    /* vitrines que andam para o lado: setas nas pontas (no computador), bordas
       esmaecidas onde ainda há livros e arrastar com o mouse. No celular o dedo
       já rola o trilho; as setas ficam escondidas pelo CSS. */
    document.querySelectorAll('[data-arrastavel]').forEach(function (trilho) {
        var caixa = document.createElement('div');
        caixa.className = 'carrossel';
        trilho.parentNode.insertBefore(caixa, trilho);
        caixa.appendChild(trilho);

        var seta = function (sentido, rotulo) {
            var botao = document.createElement('button');
            botao.type = 'button';
            botao.className = 'carrossel__seta carrossel__seta--' + (sentido < 0 ? 'ant' : 'prox');
            botao.setAttribute('aria-label', rotulo);
            botao.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' +
                (sentido < 0 ? 'M14.5 5.5L8 12l6.5 6.5' : 'M9.5 5.5L16 12l-6.5 6.5') + '"/></svg>';
            botao.addEventListener('click', function () {
                // anda quase uma tela: o último livro visível vira o primeiro
                trilho.scrollBy({ left: sentido * Math.max(trilho.clientWidth * 0.8, 200), behavior: 'smooth' });
            });
            caixa.appendChild(botao);

            return botao;
        };

        var anterior = seta(-1, 'Ver livros anteriores');
        var proxima = seta(1, 'Ver mais livros');

        var atualiza = function () {
            var max = trilho.scrollWidth - trilho.clientWidth;
            var inicio = trilho.scrollLeft <= 4;
            var fim = trilho.scrollLeft >= max - 4;

            caixa.classList.toggle('carrossel--rola', max > 4);
            caixa.classList.toggle('carrossel--inicio', inicio);
            caixa.classList.toggle('carrossel--fim', fim);
            anterior.disabled = inicio;
            proxima.disabled = fim;
        };

        trilho.addEventListener('scroll', atualiza, { passive: true });
        window.addEventListener('resize', atualiza);

        // o filtro de categorias esconde e mostra cartões: o tamanho do trilho muda
        if ('MutationObserver' in window) {
            new MutationObserver(function () {
                window.requestAnimationFrame(atualiza);
            }).observe(trilho, { attributes: true, attributeFilter: ['hidden'], subtree: true });
        }

        window.addEventListener('load', atualiza);
        atualiza();

        /* arrastar com o mouse */
        var arrastando = false;
        var arrastou = false;
        var inicioX = 0;
        var inicioScroll = 0;
        var ultimoX = 0;
        var ultimoT = 0;
        var velocidade = 0;

        // sem isto o navegador "pega" a capa ou o link e o trilho não anda
        trilho.addEventListener('dragstart', function (evento) {
            evento.preventDefault();
        });

        trilho.addEventListener('pointerdown', function (evento) {
            if (evento.pointerType !== 'mouse' || evento.button !== 0) {
                return;
            }

            arrastando = true;
            arrastou = false;
            inicioX = ultimoX = evento.clientX;
            ultimoT = evento.timeStamp;
            inicioScroll = trilho.scrollLeft;
            velocidade = 0;
        });

        trilho.addEventListener('pointermove', function (evento) {
            if (!arrastando) {
                return;
            }

            var distancia = evento.clientX - inicioX;

            if (!arrastou && Math.abs(distancia) > 5) {
                arrastou = true;
                caixa.classList.add('carrossel--arrastando');
                trilho.setPointerCapture(evento.pointerId);
            }

            if (arrastou) {
                var dt = Math.max(1, evento.timeStamp - ultimoT);
                velocidade = (evento.clientX - ultimoX) / dt;
                ultimoX = evento.clientX;
                ultimoT = evento.timeStamp;
                trilho.scrollLeft = inicioScroll - distancia;
            }
        });

        var solta = function () {
            if (!arrastando) {
                return;
            }

            arrastando = false;
            caixa.classList.remove('carrossel--arrastando');

            // ao soltar, o trilho segue um pouco no embalo do gesto
            if (arrastou && Math.abs(velocidade) > 0.2) {
                trilho.scrollBy({ left: -velocidade * 220, behavior: 'smooth' });
            }
        };

        ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (nome) {
            trilho.addEventListener(nome, solta);
        });

        // quem arrastou não queria abrir o livro em que soltou o mouse
        trilho.addEventListener('click', function (evento) {
            if (arrastou) {
                evento.preventDefault();
                evento.stopPropagation();
                arrastou = false;
            }
        }, true);
    });

    /* o painel do menu cobre a faixa de abertura inteira */
    document.querySelectorAll('.menu-principal .menu > li.menu-item-has-children').forEach(function (item) {
        var painel = item.querySelector('.sub-menu');

        if (!painel) {
            return;
        }

        var hero = document.querySelector('.hero');

        var alinhar = function () {
            if (window.innerWidth <= 900 || !hero) {
                painel.style.removeProperty('--altura-hero');
                return;
            }

            painel.style.setProperty('--altura-hero', Math.round(hero.getBoundingClientRect().height) + 'px');
        };

        item.addEventListener('mouseenter', alinhar);
        item.addEventListener('focusin', alinhar);
        window.addEventListener('resize', alinhar);
    });

    /* menu Categorias: a principal sob o mouse (ou com o foco) mostra as
       subcategorias na coluna da direita; a primeira já vem aberta */
    document.querySelectorAll('[data-painel-categorias]').forEach(function (painel) {
        var principais = Array.prototype.filter.call(painel.children, function (li) {
            return li.querySelector(':scope > .subcategorias');
        });

        if (!principais.length) {
            return;
        }

        painel.classList.add('com-js');

        var ativa = principais[0];
        var espera = null;

        ativa.classList.add('ativa');

        var ativar = function (li) {
            if (li === ativa) {
                return;
            }

            ativa.classList.remove('ativa');
            ativa = li;
            ativa.classList.add('ativa');
        };

        principais.forEach(function (li) {
            // um instante de espera: quem atravessa outra linha a caminho da
            // coluna da direita não troca a coluna sem querer
            li.addEventListener('mouseenter', function () {
                window.clearTimeout(espera);
                espera = window.setTimeout(function () {
                    ativar(li);
                }, 110);
            });

            li.addEventListener('focusin', function () {
                window.clearTimeout(espera);
                ativar(li);
            });
        });
    });

    /* filtros do catálogo: no computador, marcar uma opção já aplica, sem rolar
       até o botão. No celular o painel cobre a tela e a pessoa marca várias
       antes de tocar em "Aplicar filtros". */
    var formFiltros = document.querySelector('form.filtros');

    if (formFiltros) {
        formFiltros.addEventListener('change', function (evento) {
            var campo = evento.target;

            if ((campo.type !== 'checkbox' && campo.type !== 'range') || window.matchMedia('(max-width: 760px)').matches) {
                return;
            }

            formFiltros.classList.add('filtros--aplicando');

            if (typeof formFiltros.requestSubmit === 'function') {
                formFiltros.requestSubmit();
            } else {
                formFiltros.submit();
            }
        });
    }

    /* setas dos carrosséis do celular: data-rolar diz o sentido e data-trilho
       de quem é a régua que anda */
    document.querySelectorAll('[data-rolar]').forEach(function (seta) {
        var trilho = document.querySelector(seta.dataset.trilho);

        if (!trilho) {
            return;
        }

        seta.addEventListener('click', function () {
            trilho.scrollBy({ left: Number(seta.dataset.rolar) * trilho.clientWidth, behavior: 'smooth' });
        });
    });

    /* quantidade no carrinho: os botões mudam o número e o carrinho se atualiza */
    var carrinho = document.querySelector('[data-carrinho]');

    if (carrinho) {
        var atualizar = null;

        var pedirAtualizacao = function () {
            clearTimeout(atualizar);
            atualizar = setTimeout(function () {
                var botao = carrinho.querySelector('[name="update_cart"]');

                if (botao) {
                    botao.disabled = false;
                    botao.click();
                }
            }, 600);
        };

        carrinho.addEventListener('click', function (evento) {
            var botao = evento.target.closest('[data-passo]');

            if (!botao) {
                return;
            }

            var campo = botao.parentElement.querySelector('.passo__campo');
            var minimo = Number(campo.min || 0);
            var maximo = campo.max ? Number(campo.max) : Infinity;
            var novo = Number(campo.value || 0) + Number(botao.dataset.passo);

            campo.value = Math.min(maximo, Math.max(minimo, novo));
            pedirAtualizacao();
        });

        carrinho.addEventListener('change', function (evento) {
            if (evento.target.classList.contains('passo__campo')) {
                pedirAtualizacao();
            }
        });
    }

    /* compartilhar post: usa o compartilhamento do celular, ou copia o link */
    document.addEventListener('click', function (evento) {
        var botao = evento.target.closest('[data-compartilhar]');

        if (!botao) {
            return;
        }

        var dados = { title: botao.dataset.titulo, url: botao.dataset.url };

        if (navigator.share) {
            navigator.share(dados).catch(function () {});
            return;
        }

        if (navigator.clipboard) {
            navigator.clipboard.writeText(dados.url).then(function () {
                var antes = botao.getAttribute('aria-label');
                botao.setAttribute('aria-label', 'Link copiado');
                setTimeout(function () {
                    botao.setAttribute('aria-label', antes);
                }, 2000);
            });
        }
    });

    /* sanfonas (F.A.Q e central de ajuda): um item aberto por vez, com a altura
       animada — o <details> sozinho troca de estado sem transição nenhuma */
    var semMovimento = window.matchMedia('(prefers-reduced-motion: reduce)');
    var duracaoSanfona = 240;

    var animarPainel = function (painel, de, para, aoTerminar) {
        var encerrado = false;

        var encerrar = function () {
            if (encerrado) {
                return;
            }

            encerrado = true;
            var corrente = painel.animacao;
            painel.animacao = null;

            // pelo relógio a animação ainda pode estar rodando; sem largar dela
            // o painel ficaria preso na altura do meio do caminho
            if (corrente && corrente.playState === 'running') {
                corrente.cancel();
            }

            aoTerminar();
        };

        if (painel.animacao) {
            painel.animacao.cancel();
        }

        if (semMovimento.matches) {
            encerrar();
            return;
        }

        painel.animacao = painel.animate(
            { height: [de + 'px', para + 'px'], opacity: [de ? 1 : 0, para ? 1 : 0] },
            { duration: duracaoSanfona, easing: 'ease' }
        );

        painel.animacao.onfinish = encerrar;

        // se outro clique cancelar esta animação, o estado é de quem cancelou
        painel.animacao.oncancel = function () {
            encerrado = true;
        };

        // em aba de segundo plano os quadros não rodam e o onfinish nunca chega;
        // o relógio continua andando e fecha o item mesmo assim
        setTimeout(encerrar, duracaoSanfona + 30);
    };

    var montarSanfona = function (lista, seletorGatilho, seletorPainel, aoAbrir) {
        if (!lista) {
            return null;
        }

        var itens = [].slice.call(lista.children).filter(function (filho) {
            return filho.tagName === 'DETAILS';
        });

        var fechar = function (item) {
            var painel = item.querySelector(seletorPainel);

            animarPainel(painel, painel.offsetHeight, 0, function () {
                item.open = false;
            });
        };

        var abrir = function (item) {
            itens.forEach(function (outro) {
                if (outro !== item && outro.open) {
                    fechar(outro);
                }
            });

            if (item.open) {
                return;
            }

            item.open = true;
            var painel = item.querySelector(seletorPainel);
            animarPainel(painel, 0, painel.offsetHeight, function () {});

            if (aoAbrir) {
                aoAbrir(item);
            }
        };

        itens.forEach(function (item) {
            item.querySelector(seletorGatilho).addEventListener('click', function (evento) {
                // o clique abriria o details na hora, sem passar pela animação
                evento.preventDefault();

                if (item.open) {
                    fechar(item);
                    return;
                }

                abrir(item);
            });
        });

        return { abrir: abrir };
    };

    montarSanfona(document.querySelector('.faq'), '.faq__pergunta', '.faq__resposta');

    /* central de ajuda: os atalhos do topo abrem o cartão do tema */
    var atalhos = [].slice.call(document.querySelectorAll('.ajuda-atalho'));

    var marcarAtalho = function (cartao) {
        atalhos.forEach(function (atalho) {
            atalho.classList.toggle('ajuda-atalho--ativo', atalho.getAttribute('href') === '#' + cartao.id);
        });
    };

    var ajuda = montarSanfona(document.querySelector('.ajuda-lista'), '.ajuda-card__resumo', '.ajuda-card__painel', marcarAtalho);

    if (ajuda) {
        atalhos.forEach(function (atalho) {
            atalho.addEventListener('click', function (evento) {
                var cartao = document.querySelector(atalho.getAttribute('href'));

                if (!cartao) {
                    return;
                }

                evento.preventDefault();
                ajuda.abrir(cartao);
                marcarAtalho(cartao);
                cartao.scrollIntoView({ behavior: semMovimento.matches ? 'auto' : 'smooth', block: 'center' });
            });
        });
    }

    /* central de ajuda: a busca filtra perguntas e respostas na própria página.
       A página já chega filtrada pelo endereço (?duvida=); aqui o filtro acompanha
       a digitação, sem recarregar. */
    var buscaAjuda = document.querySelector('[data-ajuda-busca]');
    var resultadoAjuda = document.querySelector('[data-ajuda-resultado]');

    if (buscaAjuda && resultadoAjuda) {
        var campoAjuda = buscaAjuda.querySelector('input[type="search"]');
        var contagemAjuda = resultadoAjuda.querySelector('[data-ajuda-contagem]');
        var atalhoRastreio = resultadoAjuda.querySelector('[data-ajuda-rastreio]');
        var atalhoContato = resultadoAjuda.querySelector('[data-ajuda-contato]');
        var limparAjuda = resultadoAjuda.querySelector('[data-ajuda-limpar]');
        var cartoesAjuda = [].slice.call(document.querySelectorAll('.ajuda-card'));

        var semAcento = function (texto) {
            return texto.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, ' ').trim();
        };

        var filtrarAjuda = function () {
            var digitado = campoAjuda.value.trim();
            var termo = semAcento(digitado);
            var achadas = [];

            cartoesAjuda.forEach(function (cartao, indice) {
                var noTema = 0;

                [].forEach.call(cartao.querySelectorAll('[data-ajuda-pergunta]'), function (pergunta) {
                    var casa = termo === '' || semAcento(pergunta.textContent).indexOf(termo) !== -1;

                    pergunta.hidden = !casa;

                    if (termo === '') {
                        pergunta.open = false;
                    } else if (casa) {
                        noTema++;
                        achadas.push(pergunta);
                    }
                });

                // na busca abrem os temas com resposta encontrada; fora dela, o primeiro
                cartao.hidden = termo !== '' && noTema === 0;
                cartao.open = termo === '' ? indice === 0 : noTema > 0;
            });

            atalhos.forEach(function (atalho, indice) {
                atalho.classList.toggle('ajuda-atalho--ativo', termo === '' && indice === 0);
            });

            resultadoAjuda.hidden = termo === '';

            if (termo === '') {
                return;
            }

            // poucas respostas encontradas já abrem; muitas ficam em lista, para escolher
            achadas.forEach(function (pergunta) {
                pergunta.open = achadas.length <= 4;
            });

            if (achadas.length === 0) {
                contagemAjuda.textContent = 'Não encontramos respostas para “' + digitado + '”. Fale com a nossa equipe.';
            } else {
                contagemAjuda.textContent = achadas.length + (achadas.length === 1 ? ' resposta' : ' respostas') + ' para “' + digitado + '”.';
            }

            atalhoRastreio.hidden = !/rastre|acompanh/.test(termo);
            atalhoContato.hidden = achadas.length > 0;
        };

        campoAjuda.addEventListener('input', filtrarAjuda);

        // Enter não recarrega: leva o foco à primeira resposta encontrada
        buscaAjuda.addEventListener('submit', function (evento) {
            evento.preventDefault();
            filtrarAjuda();

            var primeira = document.querySelector('.ajuda-card:not([hidden]) [data-ajuda-pergunta]:not([hidden]) summary');

            if (campoAjuda.value.trim() !== '' && primeira) {
                primeira.focus();
                primeira.scrollIntoView({ behavior: semMovimento.matches ? 'auto' : 'smooth', block: 'center' });
            }
        });

        limparAjuda.addEventListener('click', function (evento) {
            evento.preventDefault();
            campoAjuda.value = '';
            filtrarAjuda();
            campoAjuda.focus();
        });

        // link direto para uma resposta (#duvida-20): abre o tema e a resposta
        var abrirDuvida = function () {
            var alvo = /^#duvida-\d+$/.test(window.location.hash) ? document.querySelector(window.location.hash) : null;

            if (!alvo) {
                return;
            }

            cartoesAjuda.forEach(function (cartao) {
                cartao.open = cartao.contains(alvo);
            });

            alvo.hidden = false;
            alvo.open = true;
            alvo.scrollIntoView({ block: 'center' });
        };

        abrirDuvida();
        window.addEventListener('hashchange', abrirDuvida);
    }

    /* envio do manuscrito: arrastar o arquivo e mostrar o nome escolhido */
    var areaArquivo = document.querySelector('[data-arquivo]');

    if (areaArquivo) {
        var entrada = areaArquivo.querySelector('input[type="file"]');
        var chamada = areaArquivo.querySelector('.arquivo__chamada');
        var textoOriginal = chamada.innerHTML;

        var mostrarEscolhido = function () {
            chamada.textContent = entrada.files && entrada.files.length
                ? entrada.files[0].name
                : '';

            if (!chamada.textContent) {
                chamada.innerHTML = textoOriginal;
            }

            // acima do limite do servidor o envio inteiro se perde: avisa antes
            var limite = Number(areaArquivo.dataset.limite || 0);
            var grande = limite && entrada.files.length && entrada.files[0].size > limite;

            entrada.setCustomValidity(grande ? 'O arquivo passa do limite de ' + Math.round(limite / 1048576) + ' MB.' : '');

            if (grande) {
                entrada.reportValidity();
            }
        };

        entrada.addEventListener('change', mostrarEscolhido);

        ['dragenter', 'dragover'].forEach(function (evento) {
            areaArquivo.addEventListener(evento, function (e) {
                e.preventDefault();
                areaArquivo.classList.add('arquivo--sobre');
            });
        });

        ['dragleave', 'drop'].forEach(function (evento) {
            areaArquivo.addEventListener(evento, function (e) {
                e.preventDefault();
                areaArquivo.classList.remove('arquivo--sobre');
            });
        });

        areaArquivo.addEventListener('drop', function (e) {
            if (!e.dataTransfer || !e.dataTransfer.files.length) {
                return;
            }

            entrada.files = e.dataTransfer.files;
            mostrarEscolhido();
        });
    }

    /* no celular a coluna de filtros começa fechada e abre pelos botões de
       funil; sem JavaScript ela fica aberta, que também funciona */
    var caixaFiltros = document.querySelector('.filtros-caixa');

    if (caixaFiltros) {
        if (window.matchMedia('(max-width: 760px)').matches) {
            caixaFiltros.open = false;
        }

        var noCelular = function () {
            return window.matchMedia('(max-width: 760px)').matches;
        };

        var mostrarFiltros = function (abrir) {
            caixaFiltros.open = abrir;
            // no celular o painel cobre a página, então a página atrás trava
            document.body.classList.toggle('filtros-abertos', abrir && noCelular());

            if (abrir && !noCelular()) {
                caixaFiltros.scrollIntoView({ behavior: semMovimento.matches ? 'auto' : 'smooth', block: 'start' });
            }
        };

        document.querySelectorAll('[data-abrir-filtros]').forEach(function (botao) {
            botao.addEventListener('click', function () {
                mostrarFiltros(!caixaFiltros.open);
            });
        });

        // tocar fora do painel fecha
        caixaFiltros.addEventListener('click', function (evento) {
            if (noCelular() && evento.target === caixaFiltros) {
                mostrarFiltros(false);
            }
        });

        document.addEventListener('keydown', function (evento) {
            if (evento.key === 'Escape' && caixaFiltros.open && noCelular()) {
                mostrarFiltros(false);
            }
        });
    }

    /* filtros do catálogo: "ver todas" e a busca dentro do grupo */
    document.querySelectorAll('[data-filtro]').forEach(function (grupo) {
        var mais = grupo.querySelector('[data-filtro-mais]');
        var busca = grupo.querySelector('[data-filtro-busca]');

        if (mais) {
            mais.addEventListener('click', function () {
                var escondidos = grupo.querySelectorAll('[data-extra]');
                var abrindo = escondidos[0] && escondidos[0].hidden;

                escondidos.forEach(function (item) {
                    item.hidden = !abrindo;
                });

                mais.textContent = abrindo ? 'Ver menos' : 'Ver todas';
            });
        }

        if (busca) {
            busca.addEventListener('input', function () {
                var procurado = busca.value.trim().toLowerCase();

                grupo.querySelectorAll('.filtros__lista li').forEach(function (item) {
                    var texto = item.textContent.trim().toLowerCase();
                    // com busca em curso o "ver todas" não esconde mais nada
                    item.hidden = procurado ? texto.indexOf(procurado) === -1 : item.hasAttribute('data-extra');
                });
            });
        }
    });

    /* Formato do livro: o WooCommerce entrega um <select>; aqui ele vira a
       lista de opções do layout, continuando a valer como select por baixo */
    document.querySelectorAll('.variations_form .variations select').forEach(function (select) {
        var grupo = document.createElement('div');
        grupo.className = 'formatos';

        var titulo = document.createElement('p');
        titulo.className = 'formatos__titulo';
        titulo.textContent = 'Formato';
        grupo.appendChild(titulo);

        var nome = 'formato-' + select.id;

        // a ordem do layout é impresso, e-book e o combo; o WooCommerce
        // devolve as opções em ordem alfabética
        var preferida = ['impresso', 'e-book', 'impresso-e-book'];

        var opcoes = Array.prototype.slice.call(select.options).sort(function (a, b) {
            var pa = preferida.indexOf(a.value);
            var pb = preferida.indexOf(b.value);

            return (pa === -1 ? 99 : pa) - (pb === -1 ? 99 : pb);
        });

        // o livro mostra sempre os três formatos; o que ele não tem fica apagado
        var rotulos = { 'impresso': 'Impresso', 'e-book': 'E-book', 'impresso-e-book': 'Impresso + E-book' };
        var existentes = {};

        opcoes.forEach(function (opcao) {
            if (opcao.value) {
                existentes[opcao.value] = true;
            }
        });

        // formato vendido em outro site (impresso na SBUS, e-book na Amazon...): a opção
        // existe e, escolhida, troca os botões da loja pelo "Comprar agora" que leva à página
        // de compra. O link vem pronto do tema, um botão por formato; o formato de fora
        // escolhido fica no atributo data-formato-fora da caixa de compra
        var caixaFormato = select.closest('[data-compra]');
        var fora = {};

        if (caixaFormato) {
            select.closest('form').querySelectorAll('.compra__principal--fora[data-formato]').forEach(function (botao) {
                fora[botao.getAttribute('data-formato')] = true;
            });
        }

        function formatoFora() {
            return caixaFormato ? (caixaFormato.getAttribute('data-formato-fora') || '') : '';
        }

        function sairDoFormatoFora() {
            if (caixaFormato) {
                caixaFormato.removeAttribute('data-formato-fora');
            }
        }

        Object.keys(rotulos).forEach(function (valor) {
            if (fora[valor]) {
                var linhaFora = document.createElement('label');
                linhaFora.className = 'formatos__opcao';
                linhaFora.setAttribute('data-chave', valor);

                var entradaFora = document.createElement('input');
                entradaFora.type = 'radio';
                entradaFora.name = nome;
                entradaFora.value = valor + '-fora';
                entradaFora.setAttribute('data-fora', valor);

                var textoFora = document.createElement('span');
                textoFora.textContent = rotulos[valor];

                entradaFora.addEventListener('change', function () {
                    // nenhum formato da loja fica escolhido: o WooCommerce limpa o preço e os botões
                    caixaFormato.setAttribute('data-formato-fora', valor);
                    select.value = '';
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    mostrarPrecoFora(caixaFormato);
                });

                linhaFora.appendChild(entradaFora);
                linhaFora.appendChild(textoFora);
                grupo.appendChild(linhaFora);

                return;
            }

            if (existentes[valor]) {
                return;
            }

            var apagada = document.createElement('label');
            apagada.className = 'formatos__opcao formatos__opcao--indisponivel';
            apagada.title = 'Formato indisponível para este livro';

            var entradaApagada = document.createElement('input');
            entradaApagada.type = 'radio';
            entradaApagada.name = nome;
            entradaApagada.disabled = true;

            var textoApagado = document.createElement('span');
            textoApagado.textContent = rotulos[valor];

            apagada.appendChild(entradaApagada);
            apagada.appendChild(textoApagado);
            apagada.setAttribute('data-chave', valor);
            grupo.appendChild(apagada);
        });

        opcoes.forEach(function (opcao) {
            // o formato vendido em outro site já entrou acima, com o botão do link
            if (!opcao.value || fora[opcao.value]) {
                return;
            }

            var linha = document.createElement('label');
            linha.className = 'formatos__opcao';

            var entrada = document.createElement('input');
            entrada.type = 'radio';
            entrada.name = nome;
            entrada.value = opcao.value;
            entrada.checked = select.value === opcao.value;

            var texto = document.createElement('span');
            texto.textContent = opcao.textContent;

            entrada.addEventListener('change', function () {
                select.value = entrada.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            });

            linha.appendChild(entrada);
            linha.appendChild(texto);
            grupo.appendChild(linha);
        });

        // as opções apagadas entram na ordem do layout, entre as disponíveis
        var ordenadas = Array.prototype.slice.call(grupo.querySelectorAll('.formatos__opcao'));

        ordenadas.forEach(function (linha) {
            var entrada = linha.querySelector('input');
            // as disponíveis têm o valor no próprio campo; as apagadas, o data-chave
            var chave = linha.getAttribute('data-chave') || entrada.value;

            linha.setAttribute('data-ordem', preferida.indexOf(chave));
        });

        ordenadas.sort(function (a, b) {
            return Number(a.getAttribute('data-ordem')) - Number(b.getAttribute('data-ordem'));
        }).forEach(function (linha) {
            grupo.appendChild(linha);
        });

        // o WooCommerce também muda o select sozinho (ex.: ao limpar a escolha)
        select.addEventListener('change', function () {
            if (select.value) {
                sairDoFormatoFora();
            }

            // sem formato da loja escolhido, o formato de outro site continua marcado
            var atualFora = select.value ? '' : formatoFora();

            grupo.querySelectorAll('input[type="radio"]').forEach(function (entrada) {
                var deFora = entrada.getAttribute('data-fora');

                entrada.checked = select.value
                    ? (!deFora && entrada.value === select.value)
                    : (atualFora !== '' && deFora === atualFora);
            });
        });

        var tabela = select.closest('.variations');
        tabela.parentNode.insertBefore(grupo, tabela);
        tabela.hidden = true;

        if (select.value && fora[select.value]) {
            // formato padrão do produto que passou a ser vendido em outro site
            select.value = '';
        }

        if (select.value) {
            // endereço que já chega com um formato da loja escolhido (?attribute_pa_formato=e-book)
            sairDoFormatoFora();
        }

        if (!select.value) {
            // a página abre no primeiro formato do layout; se ele é vendido em outro
            // site, o botão de compra já nasce levando à página de destino
            var inicial = formatoFora();
            var marcada = inicial ? grupo.querySelector('input[data-fora="' + inicial + '"]') : null;
            var primeira = marcada || grupo.querySelector('input[type="radio"]:not(:disabled)');

            if (primeira && primeira.hasAttribute('data-fora')) {
                primeira.checked = true;
                caixaFormato.setAttribute('data-formato-fora', primeira.getAttribute('data-fora'));
                mostrarPrecoFora(caixaFormato);
            } else if (primeira) {
                sairDoFormatoFora();
                primeira.checked = true;
                select.value = primeira.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            } else {
                sairDoFormatoFora();
            }
        }
    });

    /* formato vendido em outro site escolhido: o topo da caixa mostra o preço cadastrado
       nesse formato (vem pronto no botão do link) e fica sem parcelas, que são condição
       da loja. Devolve false quando o formato escolhido é da loja */
    function mostrarPrecoFora(caixa) {
        var formato = caixa ? (caixa.getAttribute('data-formato-fora') || '') : '';

        if (!formato) {
            return false;
        }

        var botao = caixa.querySelector('.compra__principal--fora[data-formato="' + formato + '"]');
        var preco = caixa.querySelector('[data-compra-preco]');
        var parcelas = caixa.querySelector('[data-compra-parcelas]');

        if (preco) {
            preco.innerHTML = botao ? (botao.getAttribute('data-preco') || '') : '';
        }

        if (parcelas) {
            parcelas.textContent = '';
        }

        return true;
    }

    /* livro sem nenhum formato vendido pela loja: a escolha de formato sai pronta do
       tema e troca qual botão "Comprar agora" (qual link) e qual preço ficam à mostra */
    document.querySelectorAll('[data-formatos-fora]').forEach(function (bloco) {
        var caixa = bloco.closest('[data-compra]');

        if (!caixa) {
            return;
        }

        bloco.querySelectorAll('input[type="radio"]:not(:disabled)').forEach(function (entrada) {
            entrada.addEventListener('change', function () {
                if (entrada.checked) {
                    caixa.setAttribute('data-formato-fora', entrada.value);
                    mostrarPrecoFora(caixa);
                }
            });
        });
    });

    /* ao escolher o formato, o preço e as parcelas do topo acompanham */
    var caixaCompra = document.querySelector('[data-compra]');

    if (caixaCompra && window.jQuery) {
        var alvoPreco = caixaCompra.querySelector('[data-compra-preco]');
        var alvoParcelas = caixaCompra.querySelector('[data-compra-parcelas]');
        // a página pode abrir já no preço de um formato de outro site: o preço geral do livro vem no data-geral
        var precoInicial = alvoPreco ? (alvoPreco.hasAttribute('data-geral') ? alvoPreco.getAttribute('data-geral') : alvoPreco.innerHTML) : '';
        var parcelasInicial = alvoParcelas ? (alvoParcelas.hasAttribute('data-geral') ? alvoParcelas.getAttribute('data-geral') : alvoParcelas.innerHTML) : '';
        var vezes = Number(caixaCompra.dataset.parcelas || 6);

        window.jQuery(document).on('found_variation', function (evento, variacao) {
            if (alvoPreco && variacao.price_html) {
                alvoPreco.innerHTML = variacao.price_html;
            }

            if (alvoParcelas && variacao.display_price) {
                var parcela = (variacao.display_price / vezes).toFixed(2).replace('.', ',');
                alvoParcelas.textContent = 'ou ' + vezes + 'x de R$ ' + parcela + ' sem juros';
            } else if (alvoParcelas) {
                // formato grátis: não há parcela
                alvoParcelas.textContent = '';
            }
        });

        window.jQuery(document).on('reset_data', function () {
            // nenhum formato da loja escolhido porque o escolhido é de outro site: vale o preço dele
            if (mostrarPrecoFora(caixaCompra)) {
                return;
            }

            if (alvoPreco) {
                alvoPreco.innerHTML = precoInicial;
            }

            if (alvoParcelas) {
                alvoParcelas.innerHTML = parcelasInicial;
            }
        });
    }

    /* "Comprar agora" dos livros com formatos: só vale com um formato escolhido */
    if (window.jQuery) {
        window.jQuery(document).on('show_variation', '.variations_form', function () {
            var botao = this.querySelector('button.compra__principal');

            if (botao) {
                botao.disabled = false;
            }
        });

        window.jQuery(document).on('hide_variation', '.variations_form', function () {
            var botao = this.querySelector('button.compra__principal');

            if (botao) {
                botao.disabled = true;
            }
        });
    }

    /* página do livro: a quantidade vira o seletor [−] 1 [+] do layout */
    document.querySelectorAll('.livro-compra .quantity').forEach(function (caixa) {
        var campo = caixa.querySelector('input.qty');

        if (!campo || caixa.querySelector('.livro-qtd__botao')) {
            return;
        }

        caixa.classList.add('livro-qtd');

        [['-1', '−', 'Diminuir quantidade'], ['1', '+', 'Aumentar quantidade']].forEach(function (dados, i) {
            var botao = document.createElement('button');
            botao.type = 'button';
            botao.className = 'livro-qtd__botao livro-qtd__botao--' + (i ? 'mais' : 'menos');
            botao.textContent = dados[1];
            botao.setAttribute('aria-label', dados[2]);
            botao.addEventListener('click', function () {
                var minimo = Number(campo.min || 1);
                var maximo = campo.max ? Number(campo.max) : Infinity;
                campo.value = Math.min(maximo, Math.max(minimo, Number(campo.value || 1) + Number(dados[0])));
                campo.dispatchEvent(new Event('change', { bubbles: true }));
            });

            if (i) {
                caixa.appendChild(botao);
            } else {
                caixa.insertBefore(botao, caixa.firstChild);
            }
        });
    });

    /* abas da página do livro */
    var abas = document.querySelector('[data-abas]');

    if (abas) {
        abas.querySelectorAll('[data-aba]').forEach(function (botao) {
            botao.addEventListener('click', function () {
                abas.querySelectorAll('[data-aba]').forEach(function (outro) {
                    var ativa = outro === botao;
                    outro.classList.toggle('abas__botao--ativa', ativa);
                    outro.setAttribute('aria-selected', ativa ? 'true' : 'false');
                });

                abas.querySelectorAll('[data-painel]').forEach(function (painel) {
                    painel.hidden = painel.dataset.painel !== botao.dataset.aba;
                });
            });
        });

        // "Ver todos os capítulos" (página do capítulo) chega com #capitulos
        var abaDoEndereco = window.location.hash.slice(1);
        var botaoDoEndereco = abaDoEndereco ? abas.querySelector('[data-aba="' + abaDoEndereco.replace(/[^a-z-]/g, '') + '"]') : null;

        if (botaoDoEndereco) {
            botaoDoEndereco.click();
            abas.scrollIntoView({ block: 'start' });
        }
    }

    /* ficha em PDF: nome e e-mail antes de abrir (leads do conexao-doi) */
    var modalFicha = document.querySelector('[data-ficha-modal]');

    if (modalFicha) {
        var formFicha = modalFicha.querySelector('[data-ficha-form]');
        var erroFicha = modalFicha.querySelector('[data-ficha-erro]');
        var enviarFicha = modalFicha.querySelector('[data-ficha-enviar]');
        var fichaAtual = null;

        var mostrarErroFicha = function (texto) {
            erroFicha.textContent = texto;
            erroFicha.hidden = !texto;
        };

        // nome e e-mail ficam neste navegador para a próxima ficha
        try {
            var leitor = JSON.parse(window.localStorage.getItem('conexao-ficha-leitor') || 'null');

            if (leitor) {
                formFicha.elements.nome.value = leitor.nome || '';
                formFicha.elements.email.value = leitor.email || '';
            }
        } catch (erro) {}

        document.addEventListener('click', function (evento) {
            var botao = evento.target.closest('[data-ficha]');

            if (!botao) {
                return;
            }

            evento.preventDefault();
            fichaAtual = botao.getAttribute('data-ficha');
            modalFicha.querySelector('[data-ficha-rotulo]').textContent = botao.getAttribute('data-ficha-tipo') === 'capitulo' ? 'do capítulo' : 'do livro';
            mostrarErroFicha('');
            modalFicha.showModal();
            (formFicha.elements.nome.value ? formFicha.elements.email.value ? enviarFicha : formFicha.elements.email : formFicha.elements.nome).focus();
        });

        modalFicha.querySelector('[data-ficha-fechar]').addEventListener('click', function () {
            modalFicha.close();
        });

        // clique fora da caixa fecha
        modalFicha.addEventListener('click', function (evento) {
            if (evento.target === modalFicha) {
                modalFicha.close();
            }
        });

        formFicha.addEventListener('submit', function (evento) {
            evento.preventDefault();

            var campos = formFicha.elements;

            if (campos.nome.value.trim().length < 2) {
                mostrarErroFicha('Informe seu nome.');
                campos.nome.focus();
                return;
            }

            if (!campos.email.checkValidity() || !campos.email.value) {
                mostrarErroFicha('Informe um e-mail válido.');
                campos.email.focus();
                return;
            }

            if (!campos.aceite.checked) {
                mostrarErroFicha('Para abrir a ficha, aceite a política de privacidade.');
                campos.aceite.focus();
                return;
            }

            // a aba nova abre já no clique (senão o navegador bloqueia) e recebe o PDF depois
            var janela = window.open('', '_blank');
            enviarFicha.disabled = true;
            mostrarErroFicha('');

            fetch(formFicha.dataset.api, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({
                    post_id: Number(fichaAtual),
                    nome: campos.nome.value.trim(),
                    email: campos.email.value.trim(),
                    aceite: true,
                    novidades: campos.novidades.checked,
                    site: campos.site.value
                })
            })
                .then(function (resposta) {
                    return resposta.json().then(function (dados) {
                        if (!resposta.ok || !dados.url) {
                            throw new Error(dados && dados.message ? dados.message : 'Não foi possível abrir a ficha agora.');
                        }

                        return dados.url;
                    });
                })
                .then(function (url) {
                    try {
                        window.localStorage.setItem('conexao-ficha-leitor', JSON.stringify({ nome: campos.nome.value.trim(), email: campos.email.value.trim() }));
                    } catch (erro) {}

                    if (janela) {
                        janela.location = url;
                    } else {
                        window.location.href = url;
                    }

                    modalFicha.close();
                })
                .catch(function (erro) {
                    if (janela) {
                        janela.close();
                    }

                    mostrarErroFicha(erro.message || 'Não foi possível abrir a ficha agora.');
                })
                .then(function () {
                    enviarFicha.disabled = false;
                });
        });
    }

    /* favoritar capítulo: guardado só neste navegador */
    var favoritar = document.querySelector('[data-favoritar]');

    if (favoritar) {
        var lerFavoritos = function () {
            try {
                return JSON.parse(window.localStorage.getItem('conexao-favoritos') || '[]');
            } catch (erro) {
                return [];
            }
        };

        var marcarFavorito = function (ligado) {
            favoritar.setAttribute('aria-pressed', ligado ? 'true' : 'false');
            favoritar.querySelector('.capitulo__acao-rotulo').textContent = ligado ? 'Favoritado' : 'Favoritar';
        };

        marcarFavorito(lerFavoritos().indexOf(favoritar.dataset.favoritar) !== -1);

        favoritar.addEventListener('click', function () {
            var lista = lerFavoritos();
            var posicao = lista.indexOf(favoritar.dataset.favoritar);

            if (posicao === -1) {
                lista.push(favoritar.dataset.favoritar);
            } else {
                lista.splice(posicao, 1);
            }

            try {
                window.localStorage.setItem('conexao-favoritos', JSON.stringify(lista));
            } catch (erro) {}

            marcarFavorito(posicao === -1);
        });
    }

    /* frete e prazo na página do livro */
    var caixaFrete = document.querySelector('[data-frete]');

    if (caixaFrete) {
        var campoCep = caixaFrete.querySelector('[data-frete-cep]');
        var resposta = caixaFrete.querySelector('[data-frete-resposta]');
        var botaoFrete = caixaFrete.querySelector('[data-frete-calcular]');

        campoCep.addEventListener('input', function () {
            var numeros = campoCep.value.replace(/\D/g, '').slice(0, 8);
            campoCep.value = numeros.length > 5 ? numeros.slice(0, 5) + '-' + numeros.slice(5) : numeros;
        });

        var calcular = function () {
            resposta.textContent = 'Calculando...';

            var dados = new FormData();
            dados.append('action', 'conexao_frete');
            dados.append('nonce', caixaFrete.dataset.nonce);
            dados.append('produto', caixaFrete.dataset.produto);
            dados.append('cep', campoCep.value);

            fetch(conexaoTema.ajax, { method: 'POST', body: dados, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (retorno) {
                    if (!retorno.success) {
                        resposta.textContent = retorno.data && retorno.data.mensagem ? retorno.data.mensagem : 'Não foi possível calcular agora.';
                        return;
                    }

                    var lista = document.createElement('ul');

                    retorno.data.opcoes.forEach(function (opcao) {
                        var item = document.createElement('li');
                        item.innerHTML = '<span></span><b></b>';
                        item.querySelector('span').textContent = opcao.nome;
                        item.querySelector('b').textContent = opcao.valor;
                        lista.appendChild(item);
                    });

                    resposta.textContent = '';
                    resposta.appendChild(lista);
                })
                .catch(function () {
                    resposta.textContent = 'Não foi possível calcular agora.';
                });
        };

        botaoFrete.addEventListener('click', calcular);

        campoCep.addEventListener('keydown', function (evento) {
            if (evento.key === 'Enter') {
                evento.preventDefault();
                calcular();
            }
        });
    }

    /* página do livro: miniaturas de capa e amostra trocam a imagem grande */
    var capa = document.querySelector('[data-amostras]');

    if (capa) {
        // na página do livro a capa fica dentro da moldura (data-amostras-grande)
        var grande = capa.querySelector(':scope > img') || capa.querySelector('[data-amostras-grande]');
        var miniaturas = Array.prototype.slice.call(capa.querySelectorAll('.produto__amostra'));
        var amostraAtual = 0;

        var escolherAmostra = function (indice) {
            var miniatura = miniaturas[indice];

            if (!miniatura) {
                return;
            }

            amostraAtual = indice;

            if (grande) {
                grande.removeAttribute('srcset');
                grande.removeAttribute('sizes');
                grande.src = miniatura.getAttribute('data-grande');
            }

            miniaturas.forEach(function (outra) {
                outra.classList.toggle('e-atual', outra === miniatura);
                outra.setAttribute('aria-pressed', outra === miniatura ? 'true' : 'false');
            });

            // a miniatura escolhida fica à vista na faixa
            var trilhoAmostras = miniatura.parentElement;
            var caixaTrilho = trilhoAmostras.getBoundingClientRect();
            var caixaMiniatura = miniatura.getBoundingClientRect();

            if (caixaMiniatura.left < caixaTrilho.left || caixaMiniatura.right > caixaTrilho.right) {
                trilhoAmostras.scrollLeft += caixaMiniatura.left - caixaTrilho.left - (caixaTrilho.width - caixaMiniatura.width) / 2;
            }
        };

        /* visualizador: a página da amostra abre em tamanho de leitura, com setas
           (e as setas do teclado) para folhear; a moldura da capa é pequena demais */
        var modalAmostra = capa.querySelector('[data-amostra-modal]');
        var abrirAmostra = null;

        if (modalAmostra && typeof modalAmostra.showModal === 'function') {
            var palcoAmostra = modalAmostra.querySelector('[data-amostra-palco]');
            var imagemAmostra = modalAmostra.querySelector('[data-amostra-imagem]');
            var contaAmostra = modalAmostra.querySelector('[data-amostra-conta]');
            var anteriorAmostra = modalAmostra.querySelector('[data-amostra-anterior]');
            var proximaAmostra = modalAmostra.querySelector('[data-amostra-proxima]');

            var mostrarAmostra = function (indice) {
                var miniatura = miniaturas[indice];

                if (!miniatura) {
                    return;
                }

                escolherAmostra(indice);

                var endereco = miniatura.getAttribute('data-ampliada') || miniatura.getAttribute('data-grande');

                if (imagemAmostra.getAttribute('src') !== endereco) {
                    palcoAmostra.classList.add('e-carregando');
                    imagemAmostra.src = endereco;
                }

                imagemAmostra.alt = miniatura.getAttribute('aria-label') || '';
                contaAmostra.textContent = indice === 0 ? 'Capa' : 'Amostra: página ' + indice + ' de ' + (miniaturas.length - 1);
                anteriorAmostra.disabled = indice === 0;
                proximaAmostra.disabled = indice === miniaturas.length - 1;
                palcoAmostra.scrollTop = 0;

                // a página seguinte já vem a caminho
                var seguinte = miniaturas[indice + 1];

                if (seguinte) {
                    new Image().src = seguinte.getAttribute('data-ampliada') || seguinte.getAttribute('data-grande');
                }
            };

            ['load', 'error'].forEach(function (evento) {
                imagemAmostra.addEventListener(evento, function () {
                    palcoAmostra.classList.remove('e-carregando');
                });
            });

            abrirAmostra = function (indice) {
                mostrarAmostra(indice);

                if (!modalAmostra.open) {
                    document.documentElement.classList.add('amostra-aberta');
                    modalAmostra.showModal();
                }
            };

            anteriorAmostra.addEventListener('click', function () {
                mostrarAmostra(amostraAtual - 1);
            });

            proximaAmostra.addEventListener('click', function () {
                mostrarAmostra(amostraAtual + 1);
            });

            modalAmostra.querySelector('[data-amostra-fechar]').addEventListener('click', function () {
                modalAmostra.close();
            });

            // clique fora da página fecha
            modalAmostra.addEventListener('click', function (evento) {
                if (evento.target === modalAmostra || evento.target === palcoAmostra) {
                    modalAmostra.close();
                }
            });

            modalAmostra.addEventListener('keydown', function (evento) {
                if (evento.key === 'ArrowLeft') {
                    mostrarAmostra(amostraAtual - 1);
                } else if (evento.key === 'ArrowRight') {
                    mostrarAmostra(amostraAtual + 1);
                }
            });

            modalAmostra.addEventListener('close', function () {
                document.documentElement.classList.remove('amostra-aberta');
            });

            // a imagem da moldura e a lupa abrem o que está à mostra
            capa.querySelectorAll('[data-amostras-abrir], [data-amostras-grande]').forEach(function (alvo) {
                alvo.addEventListener('click', function () {
                    abrirAmostra(amostraAtual);
                });
            });

            capa.classList.add('e-ampliavel');
        }

        miniaturas.forEach(function (miniatura, indice) {
            miniatura.addEventListener('click', function () {
                // a capa só volta para a moldura; a página de amostra abre grande, para dar para ler
                if (indice > 0 && abrirAmostra) {
                    abrirAmostra(indice);
                } else {
                    escolherAmostra(indice);
                }
            });
        });
    }

    /* autores: a seta das letras anda o trilho; some quando chega ao fim */
    document.querySelectorAll('[data-letras-seta]').forEach(function (seta) {
        var trilho = seta.parentElement.querySelector('[data-letras]');

        if (!trilho) {
            return;
        }

        var atualiza = function () {
            var fim = trilho.scrollLeft + trilho.clientWidth >= trilho.scrollWidth - 4;
            seta.style.visibility = fim ? 'hidden' : '';
        };

        seta.addEventListener('click', function () {
            trilho.scrollBy({ left: trilho.clientWidth * 0.7, behavior: 'smooth' });
        });

        trilho.addEventListener('scroll', atualiza, { passive: true });
        window.addEventListener('resize', atualiza);
        atualiza();

        // a letra escolhida aparece no trilho, mesmo que esteja lá no fim
        var atual = trilho.querySelector('.e-atual');

        if (atual && atual.offsetLeft > trilho.clientWidth) {
            trilho.scrollLeft = atual.offsetLeft - trilho.clientWidth / 2;
        }
    });

    /* voltar ao topo */
    var topo = document.querySelector('.flutuante--topo');

    if (topo) {
        topo.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
}());
