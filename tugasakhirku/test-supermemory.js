import Supermemory from 'supermemory';

const client = new Supermemory({
  apiKey: process.env['SUPERMEMORY_API_KEY'], // Get from app.supermemory.ai
});

async function test() {
  // Add a memory
  const addResult = await client.add({ content: 'Catatan testing dari Laravel project' });
  console.log('Add result:', addResult);

  // Search memories
  const searchResult = await client.search.documents({ q: 'Laravel' });
  console.log('Search result:', searchResult.results);
}

test().catch(console.error);
