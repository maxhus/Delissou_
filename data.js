const ADMIN_PASSWORD = 'delissou2026';
const STORAGE_KEYS = {
  ventes: 'delissou_ventes',
};

function formatCFA(value, suffix = '') {
  const number = Number(value) || 0;
  const formatted = number.toLocaleString('fr-FR');
  return `${formatted} CFA${suffix ? ' ' + suffix : ''}`;
}

async function loadMenu() {
  return menuData;
}

async function addOrder(order) {
  // La commande est principalement préparée côté client avant d'ouvrir WhatsApp.
  // Si vous souhaitez synchroniser cette commande avec un endpoint PHP, adaptez cette fonction.
  return Promise.resolve({ ok: true });
}

async function storageSet(key, value, asRaw = false) {
  try {
    if (asRaw) {
      localStorage.setItem(key, value);
    } else {
      localStorage.setItem(key, JSON.stringify(value));
    }
    return true;
  } catch (error) {
    return false;
  }
}

async function storageGet(key, asRaw = false) {
  try {
    const data = localStorage.getItem(key);
    if (data === null) return null;
    return asRaw ? data : JSON.parse(data);
  } catch (error) {
    return null;
  }
}

const menuData = {
  bestseller: {
    label: 'Pack best seller',
    note: 'Notre format le plus demandé pour partager et découvrir Delissou.',
    price: 4500,
  },
  packs: [
    {
      id: 'crepes',
      title: 'Pack Crêpes',
      items: [
        { label: '10 crêpes', price: 2500 },
        { label: '15 crêpes', price: 3500 },
      ],
    },
    {
      id: 'beignets',
      title: 'Pack Beignets',
      items: [
        { label: '10 beignets', price: 2000 },
        { label: '20 beignets', price: 3500 },
      ],
    },
    {
      id: 'mixte',
      title: 'Pack Mixte',
      items: [
        { label: '5 crêpes + 5 beignets', price: 2500 },
        { label: '10 crêpes + 10 beignets', price: 4500 },
      ],
    },
    {
      id: 'boisson',
      title: 'Pack avec boisson',
      items: [
        { label: '5 beignets + jus', price: 1500 },
        { label: '10 beignets + 2 jus', price: 3000 },
      ],
    },
  ],
  unite: {
    title: 'À l\'unité',
    items: [
      { label: 'Crêpe simple', price: 300 },
      { label: 'Crêpe chocolat', price: 500 },
      { label: 'Crêpe chocolat banane', price: 700 },
      { label: 'Beignet simple', price: 200 },
      { label: 'Beignet fourré (chocolat/lait)', price: 250 },
    ],
  },
  anniversaire: {
    title: 'Gâteaux d\'anniversaire',
    note: 'Nos formats pour vos fêtes, anniversaires et commandes spéciales.',
    items: [
      { label: 'Petit (6–8 pers)', price: 15000 },
      { label: 'Moyen (10–15 pers)', price: 25000 },
      { label: 'Grand (16–20 pers et +)', price: 35000, plus: 'et +' },
    ],
    parfums: 'Chocolat, noix de coco, vanille, confiture, caramel',
  },
  boissons: {
    chaudes: [
      { label: 'Café', price: 500 },
      { label: 'Chocolat chaud', price: 1000 },
      { label: 'Lait chaud', price: 800 },
    ],
    jus: [
      { label: 'Jus de bissap', price: 500 },
      { label: 'Jus de gingembre', price: 500 },
      { label: 'Jus d\'ananas', price: 700 },
      { label: 'Cocktail maison', price: 1000 },
    ],
    simples: [
      { label: 'Eau', price: 300 },
      { label: 'Coca / Fanta / Sprite', price: 500 },
    ],
  },
};
