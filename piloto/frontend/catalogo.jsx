import React, {useEffect, useState} from 'react';
import {createRoot} from 'react-dom/client';

const normalize = value => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('pt-BR');

function CatalogueFilters({cards}) {
    const [query, setQuery] = useState('');
    const [category, setCategory] = useState('');
    const categories = [...new Map(cards.map(card => [card.dataset.categoryId, card.dataset.category]))];
    const matches = card => (!category || category === card.dataset.categoryId)
        && normalize(card.dataset.title).includes(normalize(query.trim()));
    const count = cards.filter(matches).length;

    useEffect(() => {
        cards.forEach(card => { card.hidden = !matches(card); });
    }, [query, category, cards]);

    return <div className="home-filters">
        <label htmlFor="catalogue-search">Buscar cursos</label>
        <input id="catalogue-search" type="search" placeholder="Digite o nome do curso"
            value={query} onChange={event => setQuery(event.target.value)} />
        <div className="home-filter-options" role="group" aria-label="Categorias">
            {[['', 'Todas'], ...categories].map(([id, name]) =>
                <button key={id} type="button" aria-pressed={category === id} onClick={() => setCategory(id)}>{name}</button>
            )}
        </div>
        <p role="status">{count === 0 ? 'Nenhum curso encontrado.' : count === 1 ? '1 curso encontrado' : count + ' cursos encontrados'}</p>
    </div>;
}

const mount = document.getElementById('catalogue-filters');
if (mount) {
    const cards = [...document.querySelectorAll('.home-card[data-category-id]')];
    createRoot(mount).render(<CatalogueFilters cards={cards} />);
}
