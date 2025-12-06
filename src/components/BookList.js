import { useState, useEffect } from '@wordpress/element';
import { Button, Spinner, SelectControl, TextControl } from '@wordpress/components';

const BookList = ({ onEdit, onAdd }) => {
    const [ books, setBooks ] = useState( [] );
    const [ isLoading, setIsLoading ] = useState( true );
    const [ page, setPage ] = useState( 1 );
    const [ totalPages, setTotalPages ] = useState( 1 );
    const [ filterStatus, setFilterStatus ] = useState( '' );
    const [ searchQuery, setSearchQuery ] = useState( '' );

    const fetchBooks = async () => {
        setIsLoading( true );
        try {
            let url = `${ libraryManagerSettings.root }?page=${ page }&per_page=10`;
            if ( filterStatus ) {
                url += `&status=${ filterStatus }`;
            }
            if ( searchQuery ) {
                url += `&search=${ encodeURIComponent( searchQuery ) }`;
            }

            const response = await fetch( url, {
                headers: { 'X-WP-Nonce': libraryManagerSettings.nonce }
            } );
            
            if ( ! response.ok ) {
                throw new Error( 'Network response was not ok' );
            }

            const total = response.headers.get( 'X-WP-TotalPages' );
            setTotalPages( parseInt( total, 10 ) || 1 );

            const data = await response.json();
            setBooks( data );
        } catch ( error ) {
            console.error( 'Error fetching books:', error );
        } finally {
            setIsLoading( false );
        }
    };

    useEffect( () => {
        const timeoutId = setTimeout( () => {
            fetchBooks();
        }, 300 ); // Debounce search
        return () => clearTimeout( timeoutId );
    }, [ page, filterStatus, searchQuery ] );

    const handleDelete = async ( id ) => {
        if ( ! confirm( 'Are you sure you want to delete this book?' ) ) {
            return;
        }

        try {
            const response = await fetch( `${ libraryManagerSettings.root }/${ id }`, {
                method: 'DELETE',
                headers: {
                    'X-WP-Nonce': libraryManagerSettings.nonce
                }
            } );

            if ( response.ok ) {
                fetchBooks();
            } else {
                alert( 'Error deleting book' );
            }
        } catch ( error ) {
            console.error( 'Error deleting book:', error );
        }
    };

    return (
        <div className="book-list">
            <div className="library-controls" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
                <div style={{ display: 'flex', gap: '10px', alignItems: 'center', flex: 1 }}>
                    <div style={{ width: '200px' }}>
                        <SelectControl
                            value={ filterStatus }
                            options={ [
                                { label: 'All Statuses', value: '' },
                                { label: 'Available', value: 'available' },
                                { label: 'Borrowed', value: 'borrowed' },
                                { label: 'Unavailable', value: 'unavailable' },
                            ] }
                            onChange={ ( value ) => { setFilterStatus( value ); setPage( 1 ); } }
                        />
                    </div>
                    <div style={{ flex: 1, maxWidth: '300px' }}>
                         <TextControl
                            value={ searchQuery }
                            onChange={ ( value ) => { setSearchQuery( value ); setPage( 1 ); } }
                            placeholder="Search books..."
                        />
                    </div>
                </div>
                <Button variant="primary" onClick={ onAdd }>Add New Book</Button>
            </div>

            { isLoading ? (
                <Spinner />
            ) : (
                <>
                    { books.length === 0 ? (
                        <p>No books found.</p>
                    ) : (
                        <table className="widefat fixed striped">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Year</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                { books.map( ( book ) => (
                                    <tr key={ book.id }>
                                        <td>{ book.title }</td>
                                        <td>{ book.author }</td>
                                        <td>{ book.publication_year }</td>
                                        <td>
                                            <span className={ `status-badge status-${ book.status }` }>
                                                { book.status }
                                            </span>
                                        </td>
                                        <td>
                                            <Button isSmall variant="secondary" onClick={ () => onEdit( book ) } style={{ marginRight: '5px' }}>
                                                Edit
                                            </Button>
                                            <Button isSmall isDestructive onClick={ () => handleDelete( book.id ) }>
                                                Delete
                                            </Button>
                                        </td>
                                    </tr>
                                ) ) }
                            </tbody>
                        </table>
                    ) }

                    { totalPages > 1 && (
                        <div className="pagination" style={{ marginTop: '15px', display: 'flex', gap: '10px', justifyContent: 'center' }}>
                            <Button 
                                disabled={ page === 1 } 
                                onClick={ () => setPage( page - 1 ) }
                                variant="secondary"
                            >
                                Previous
                            </Button>
                            <span style={{ alignSelf: 'center' }}>Page { page } of { totalPages }</span>
                            <Button 
                                disabled={ page === totalPages } 
                                onClick={ () => setPage( page + 1 ) }
                                variant="secondary"
                            >
                                Next
                            </Button>
                        </div>
                    ) }
                </>
            ) }
        </div>
    );
};

export default BookList;
