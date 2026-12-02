export const homeDesigns: Record<
    string,
    {
        headline: string;
        intro: string;
        label: string;
        featured: string;
        latest: string;
    }
> = {
    classic: {
        headline: 'Good things.\nEvery day.',
        intro: 'Thoughtful finds for the way you live. Discover your next everyday favourite.',
        label: 'Made for your everyday',
        featured: 'Everyday favourites',
        latest: 'Just landed',
    },
    minimal: {
        headline: 'Less, but\nbetter.',
        intro: 'A considered collection. Nothing extra. Just the things you reach for, again and again.',
        label: 'A considered collection',
        featured: 'The essentials',
        latest: 'New additions',
    },
    editorial: {
        headline: 'The art of\neveryday living.',
        intro: 'Objects worth knowing. Explore the stories and small details behind your everyday essentials.',
        label: 'The everyday journal',
        featured: 'Objects with a story',
        latest: 'Fresh perspectives',
    },
    spotlight: {
        headline: 'Make room for\nsomething good.',
        intro: 'Your everyday, seen in a different light. Meet the collection.',
        label: 'The spotlight collection',
        featured: 'In the spotlight',
        latest: 'The latest arrivals',
    },
    catalog: {
        headline: 'Your next great\nfind starts here.',
        intro: 'Explore the categories. Find your favourites. Make everyday shopping a little easier.',
        label: 'Welcome to your marketplace',
        featured: 'Shop the favourites',
        latest: 'New in store',
    },
    boutique: {
        headline: 'A little more\nyou.',
        intro: 'Personal touches. Thoughtful details. Find the pieces that feel right at home in your world.',
        label: 'The personal collection',
        featured: 'The boutique edit',
        latest: 'Recently discovered',
    },
    showcase: {
        headline: 'Everyday.\nExtraordinary.',
        intro: 'Simple objects. A different perspective. Take a closer look at the collection.',
        label: 'Objects for living',
        featured: 'On display',
        latest: 'New objects',
    },
    discovery: {
        headline: 'Find your\neveryday good.',
        intro: 'Follow your curiosity. Discover useful things, fresh ideas and favourites waiting to happen.',
        label: 'A fresh way to discover',
        featured: 'Good things to discover',
        latest: 'Fresh finds',
    },
    magazine: {
        headline: 'Small things.\nBig difference.',
        intro: 'The objects, ideas and everyday favourites on our radar. This is your next good read.',
        label: 'Your everyday edit',
        featured: 'The cover collection',
        latest: 'On our radar',
    },
    compact: {
        headline: 'Find it.\nMake it yours.',
        intro: 'Straight to the good stuff. Browse, search and shop your everyday essentials.',
        label: 'Your everyday shop',
        featured: 'Popular picks',
        latest: 'Recently added',
    },
    go_signature: {
        headline: 'Find your\nkind of good.',
        intro: 'Colour your everyday with thoughtful finds, useful favourites and a little more possibility.',
        label: 'The GO CSITI signature',
        featured: 'The signature selection',
        latest: 'Fresh from GO CSITI',
    },
    go_runway: {
        headline: 'Good things.\nGo further.',
        intro: 'Your next favourite deserves the spotlight. Discover the GO CSITI collection in a whole new light.',
        label: 'The GO CSITI runway',
        featured: 'Ready for your everyday',
        latest: 'Next on the runway',
    },
};

/** The server only shares a preview for verified administrators. Its session
 * selection follows navigation without changing the published website setting. */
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
    ) {
        return undefined;
    }
    const selection =
        typeof preview === 'string' &&
        Object.prototype.hasOwnProperty.call(homeDesigns, preview)
            ? preview
            : saved;
    return typeof selection === 'string' &&
        Object.prototype.hasOwnProperty.call(homeDesigns, selection)
        ? selection
        : 'classic';
}
