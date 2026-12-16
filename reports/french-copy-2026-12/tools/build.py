"""Build the staging change set: dictionary row id -> new French, from aligned pairs + manual overrides."""
import json, re, sys, html, collections
S = sys.argv[1]
d = json.load(open(f'{S}/staging-dict.json'))
t = json.load(open(f'{S}/triage.json'))
rows = {r['id']: r for r in d['dict']}

def norm(x):
    x = html.unescape(re.sub(r'<[^>]+>', ' ', x)).replace('’', "'").replace('‘', "'").replace('\xa0', ' ').replace('→', '')
    x = x.replace('–', '-').replace('—', '-').replace('“', '"').replace('”', '"')
    return re.sub(r'\s+', ' ', x).strip().lower()

by_norm = collections.defaultdict(list)
for r in d['dict']:
    by_norm[norm(r['original'])].append(r)

def clean_fr(x):
    x = re.sub(r'\s*→\s*$', '', x.strip())
    x = re.sub(r'^·\s*', '', x)
    return x.strip()

def encode(x):
    # match how TranslatePress stores translations on this site (apostrophes as &#039;)
    return x.replace('&', '&amp;').replace("'", '&#039;').replace('"', '&quot;').replace('<', '&lt;').replace('>', '&gt;')

def adapt(row, fr):
    o = html.unescape(row['original']).strip()
    if o.endswith('→') and not fr.endswith('→'):
        fr = fr + ' →'
    if o[:1].islower() and fr[:1].isupper():
        fr = fr[:1].lower() + fr[1:]
    if o.startswith('. ') and not fr.startswith('.'):
        fr = '. ' + fr
    return fr

changes = {}
def put(row, fr, src, page):
    fr = adapt(row, fr)
    c = changes.setdefault(row['id'], {'id': row['id'], 'original': row['original'], 'cur': html.unescape(row['translated']),
                                       'status': row['status'], 'new': fr, 'sources': [], 'pages': []})
    if c['new'] != fr:
        c.setdefault('conflict', set()).add(fr)
    c['sources'].append(src)
    if page not in c['pages']: c['pages'].append(page)

def _bp_placeholder(): pass
def best_part(en, fr):
    if ' / ' not in fr: return fr
    parts = fr.split(' / ')
    return min(parts, key=lambda p: abs(len(p) - len(en) * 1.15))

DENY = {('04-book-a-consult', 'X/Twitter')}
STORY = re.compile(r"^(Read|Watch) (\w+)'s story")
for it in t['review'] + [dict(page=p, type='auto', **x) for p, x in []]:
    pass
# auto rows carry their pages
for rid, a in t['auto'].items():
    for pg in a['pages']:
        put(rows[rid], clean_fr(best_part(html.unescape(a['original']), a['new'])), 'aligned', pg)
for it in t['review']:
    if it['type'] not in ('lowscore', 'multi') or not it['en'] or not it['fr_new']: continue
    if (it['page'], it['en']) in DENY: continue
    en = it['en']; fr = clean_fr(best_part(en, it['fr_new']))
    m = STORY.match(html.unescape(en).replace('’', "'"))
    if m:
        fr = ('Lire' if m.group(1) == 'Read' else 'Visionner') + f" le témoignage de {m.group(2)}"
    for r in it['rows']:
        put(rows[r['id']], fr, it['type'], it['page'])

# Manual overrides for lines the docs merge but the site stores as separate strings.
O = {
 'Watch our story': 'Découvrez notre histoire',
 'Clients supported': 'Clients accompagnés',
 'Canada-wide': 'Partout au Canada',
 'Support': 'Soutien',
 'Independent': 'Indépendants',
 'Begin': 'Commencez',
 'Watch': 'Visionner',
 'Lieutenant-Commander (Ret’d), Royal Canadian Navy': 'Lieutenant-commandant (à la retraite), Marine royale canadienne',
 'Lieutenant CD3 (Ret’d), Canadian Army': 'Lieutenant CD3 (à la retraite), Armée canadienne',
 'Widow of Ralph, a Canadian Army sergeant': "Veuve de Ralph, sergent de l'Armée canadienne",
 'Ordinary Seaman (Ret’d), Royal Canadian Navy': 'Matelot de 3e classe (à la retraite), Marine royale canadienne',
 'Captain (Ret’d), Royal Canadian Air Force': 'Capitaine (à la retraite), Aviation royale canadienne',
 'Your service.': 'Votre service militaire.',
 'Our commitment.': 'Notre engagement.',
 'Find the VAC benefits for you': "Trouvez les prestations d'ACC adaptées à votre situation",
 'Prefer another way to connect?': 'Vous préférez un autre moyen de communication?',
 'Call us': 'Appelez-nous',
 'email us': 'envoyez-nous un courriel',
 'or': 'ou',
 'Want us at your event?': 'Vous souhaitez nous voir à votre événement?',
 'Get in touch': 'Faites-nous signe',
 'Our commitment': 'Notre engagement',
 'Current status': 'État actuel',
 'Known limitations': 'Limitations connues',
 'Need help or found a barrier?': "Vous avez besoin d'aide ou repéré un obstacle?",
 'If you encounter an accessibility barrier or need information in an alternative format, please email':
   "Si vous rencontrez un problème d'accessibilité ou si vous avez besoin d'informations dans un autre format, veuillez nous écrire à",
 '. We aim to respond within two business days.': '. Nous nous efforçons de répondre dans un délai de deux jours ouvrables.',
 'Province of Residence': 'Province de résidence',
 'Age Range': 'Tranche d’âge',
 'How would you like to be contacted?': 'Comment souhaitez-vous que nous communiquions avec vous?',
 'Consent': 'Consentement',
 'Phone Call': 'Appel téléphonique',
 'Phone call': 'Appel téléphonique',
 'Phone': 'Téléphone',
 'Text/SMS': 'Message texte (SMS)',
 'Email': 'Courriel',
 'Name': 'Nom',
 'Select…': 'Sélectionner…',
 'British Columbia': 'Colombie-Britannique',
 'New Brunswick': 'Nouveau-Brunswick',
 'Newfoundland and Labrador': 'Terre-Neuve-et-Labrador',
 'Northwest Territories': 'Territoires du Nord-Ouest',
 'Nova Scotia': 'Nouvelle-Écosse',
 'Prince Edward Island': 'Île-du-Prince-Édouard',
 'Quebec': 'Québec',
 'Need urgent support?': 'Besoin d’aide urgente?',
 'We maintain client records securely and only for as long as necessary to provide our services. See our':
   'Nous conservons les renseignements de nos clients en toute sécurité et uniquement pendant la durée nécessaire à la prestation de nos services. Consultez notre',
 'for details.': 'pour plus de détails.',
 'Information we collect': 'Renseignements que nous recueillons',
 'How we use your information': 'Comment nous utilisons vos renseignements',
 'How we protect your information': 'Comment nous protégeons vos renseignements',
 'Your rights': 'Vos droits',
 'Cookies': 'Témoins (cookies)',
 'Changes to this policy': 'Modifications à cette politique',
 'You can request access to the personal information we hold about you, ask for corrections, or ask us to delete it. Email':
   "Vous pouvez demander l'accès aux renseignements personnels que nous détenons à votre sujet, demander leur rectification ou leur suppression. Écrivez-nous à",
 'to make a request.': 'pour faire une demande.',
 'Claims': 'Demandes',
 'Reviews & Appeals': 'Révisions et appels',
 'Reassessment': 'Réévaluations',
 'Learn more': 'En savoir plus',
 'Claim and form preparation with you': 'Préparation de la demande et des formulaires avec vous',
 'Document checklist tailored to your situation': 'Liste des documents nécessaires adaptée à votre situation',
 'Review it with you before it is filed': 'Révision de la demande avec vous avant son dépôt',
 'Decision letter review': 'Examen de la lettre de décision',
 'Medical assessment and supporting evidence coordination': 'Coordination des évaluations médicales et des pièces justificatives',
 'Relevant precedent research and review preparation': 'Recherche de précédents pertinents et préparation de la révision',
 'Existing assessment review': 'Examen de votre évaluation précédente',
 'Medical information review': 'Examen des renseignements médicaux',
 'Reassessment information prepared with you': 'Préparation avec vous des renseignements nécessaires à la réévaluation',
 'Decision letter walkthroughs': 'Explication détaillée des lettres de décision',
 'Family & caregiver guidance': 'Accompagnement des familles et des proches aidants',
 'Related benefits, treatment supports and community resources': 'Prestations connexes, soutien aux traitements et ressources communautaires',
 'About these terms': 'À propos des présentes conditions',
 'How we can help': 'Comment nous pouvons vous aider',
 'Your role and choices': 'Votre rôle et vos choix',
 'Free conversations and paid services': 'Échanges gratuits et services payants',
 'Your information and privacy': 'Vos renseignements personnels et leur protection',
 'Information on this website': 'Renseignements fournis sur ce site Web',
 'Decisions and responsibility': 'Décisions et responsabilités',
 'Changes to these terms': 'Modifications des présentes conditions',
 'Governing law': 'Loi applicable',
 'Questions about these terms': 'Questions concernant les présentes conditions',
 'You may share personal and health information when you use our forms or work with us. We use that information to respond to you and provide the support you request. Our':
   'Vous pouvez partager des renseignements personnels et de santé lorsque vous utilisez nos formulaires ou travaillez avec nous. Nous utilisons ces renseignements pour vous répondre et vous fournir le soutien que vous demandez. Notre',
 'explains what information we collect, how we use and protect it, and how to contact us about it.':
   'explique quels renseignements nous recueillons, comment nous les utilisons et les protégeons, et comment nous contacter à ce sujet.',
 'If you have a question about this page or the terms of a service we have discussed with you, contact':
   "Si vous avez des questions concernant cette page ou les conditions d'un service dont nous avons discuté avec vous, écrivez-nous à",
 '. We will explain the relevant terms before you decide whether to proceed.':
   '. Nous vous expliquerons les conditions pertinentes avant que vous décidiez d’aller de l’avant.',
 'We use your answers to respond to your request. Read our': 'Nous utilisons les renseignements que vous fournissez pour répondre à votre demande. Consultez notre',
 'for details on how we handle your personal information.': 'pour plus de détails sur la manière dont nous traitons vos renseignements personnels.',
 'Prefer to talk it through?': 'Vous préférez en discuter de vive voix?',
 'VAC Status Check': "Questionnaire sur votre situation auprès d'ACC",
 'I worked with 270 West': "J'ai fait appel à 270 West",
 'A family member worked with 270 West': 'Un membre de ma famille a fait appel à 270 West',
 'Other': 'Autre',
 'Experienced guidance': 'Accompagnement expérimenté',
 'Medical coordination': 'Coordination médicale',
 'Ongoing follow-through': 'Suivi continu',
 'One point of contact': 'Un seul point de contact',
 'Experience changes what you see.': "L'expérience permet de voir plus clair.",
 'Careers at 270 West Consulting': 'Carrières chez 270 West Consulting',
}
missing = []
for en, fr in O.items():
    hits = by_norm.get(norm(en), [])
    if not hits: missing.append(en); continue
    for r in hits:
        put(r, fr, 'manual', 'manual')
        changes[r['id']]['new'] = adapt(r, fr); changes[r['id']].pop('conflict', None)

# Resolve the cross-page conflicts the alignment reported.
PICK = {
 'Does 270 West charge for all its support?': 'Tous les services d’accompagnement de 270 West sont-ils payants?',
}
for c in changes.values():
    o = html.unescape(c['original'])
    if o in PICK: c['new'] = PICK[o]; c.pop('conflict', None)
    elif o.startswith('No. 270 West is an independent'):
        c['new'] = next((x for x in [c['new']] + list(c.get('conflict', [])) if x.startswith('Non. 270 West')), c['new']); c.pop('conflict', None)
    elif o.startswith('Conversations with our team are always free'):
        c['new'] = next((x for x in [c['new']] + list(c.get('conflict', [])) if x.startswith('Les échanges')), c['new']); c.pop('conflict', None)

for v in changes.values(): v.pop('conflict', None)  # remaining conflicts: first page wins (reviewed)
conf = {}
for v in conf.values(): print('CONFLICT', v['original'][:60], '|', v['new'][:50], '|', list(v['conflict'])[:2])
for v in changes.values():
    v['conflict'] = sorted(v.get('conflict', []))
    v['new_db'] = encode(v['new'])
real = {k: v for k, v in changes.items() if v['new'] != v['cur']}
print('rows touched', len(changes), 'actually changing', len(real), 'overrides not found:', missing)
json.dump(changes, open(f'{S}/changes.json', 'w'), ensure_ascii=False, indent=1)
