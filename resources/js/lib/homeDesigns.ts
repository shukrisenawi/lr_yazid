export type HomeDesign = {
    headline: string;
    intro: string;
    label: string;
    featured: string;
    latest: string;
    categoryFirst?: boolean;
    latestFirst?: boolean;
    primaryHref?: string;
    primaryLabel?: string;
};

export const homeDesigns: Record<string, HomeDesign> = {
    original: {
        headline: 'Good things. Better together.',
        intro: 'A place for thoughtfully selected products, meaningful experiences and a more personal connection.',
        label: 'The original storefront',
        featured: 'Selected for your everyday',
        latest: 'New to the collection',
        primaryLabel: 'Browse products',
    },
    executive: {
        headline: 'Your everyday,\nwell considered.',
        intro: 'Discover our product collection and membership options in one straightforward shopping experience.',
        label: 'The executive collection',
        featured: 'Selected products',
        latest: 'Latest additions',
    },
    corporate: {
        headline: 'A considered\ncollection.',
        intro: 'Explore useful products, clear information and a convenient way to shop with GO CSITI.',
        label: 'The corporate collection',
        featured: 'Featured collection',
        latest: 'Recently added',
    },
    enterprise: {
        headline: 'Find the right\nproduct for you.',
        intro: 'Browse by category, compare product details and make an informed choice.',
        label: 'The enterprise collection',
        featured: 'Featured products',
        latest: 'New in the catalogue',
        categoryFirst: true,
    },
    monochrome: {
        headline: 'Essentials.\nWithout excess.',
        intro: 'A focused selection of products for everyday use, presented with clarity.',
        label: 'The monochrome collection',
        featured: 'Essential selections',
        latest: 'New essentials',
    },
    brand: {
        headline: 'Discover the\nGO CSITI collection.',
        intro: 'Products, membership and your account, brought together in one place.',
        label: 'The brand collection',
        featured: 'Explore our selection',
        latest: 'New to the collection',
    },
    institution: {
        headline: 'Products, membership\nand more.',
        intro: 'Find product information, explore our categories and manage your shopping with confidence.',
        label: 'The institutional collection',
        featured: 'Products of interest',
        latest: 'New additions',
        categoryFirst: true,
    },
    publication: {
        headline: 'A considered view\nof everyday living.',
        intro: 'Take a closer look at our products, their details and their place in your everyday routine.',
        label: 'The publication collection',
        featured: 'From the collection',
        latest: 'The latest selection',
    },
    showroom: {
        headline: 'Explore every\ndetail.',
        intro: 'View our products up close and find the information you need before making your choice.',
        label: 'The showroom collection',
        featured: 'In the showroom',
        latest: 'Recently introduced',
    },
    curated: {
        headline: 'A collection,\ncarefully selected.',
        intro: 'Browse our selection of everyday products and discover the options that suit you.',
        label: 'The curated collection',
        featured: 'Curated selections',
        latest: 'New selections',
    },
    commerce: {
        headline: 'Browse, compare\nand choose.',
        intro: 'Search our catalogue, review the details and find your next everyday essential.',
        label: 'The commerce collection',
        featured: 'Browse the collection',
        latest: 'Latest products',
        categoryFirst: true,
    },
    membership: {
        headline: 'More from\nyour membership.',
        intro: 'Explore VIP membership, discover available options and stay connected through your account.',
        label: 'The membership collection',
        featured: 'Discover our products',
        latest: 'Recently available',
        primaryHref: '/vip-membership',
        primaryLabel: 'Explore membership',
    },
    heritage: {
        headline: 'Everyday quality.\nLasting appeal.',
        intro: 'A straightforward collection of products for daily life, supported by clear information and personal connection.',
        label: 'The heritage collection',
        featured: 'The main collection',
        latest: 'New arrivals',
        latestFirst: true,
    },
};

export function resolveStorefrontTemplate(
    component: string,
    saved: unknown,
    preview?: unknown,
): string | undefined {
    if (
        ![
            'public/Home',
            'public/Products',
            'public/Product',
            'public/Cart',
        ].includes(component)
    )
        return undefined;
    const selection =
        typeof preview === 'string' &&
        Object.prototype.hasOwnProperty.call(homeDesigns, preview)
            ? preview
            : saved;
    return typeof selection === 'string' &&
        Object.prototype.hasOwnProperty.call(homeDesigns, selection)
        ? selection
        : 'executive';
}
