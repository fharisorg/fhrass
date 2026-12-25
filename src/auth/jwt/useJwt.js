import axios from 'axios'
import useJwt from '@core/auth/jwt/useJwt'

// Template demo helper, still imported by the theme's default navbar. It gets its
// own axios instance so its refresh-token interceptors don't affect real API calls.
const { jwt } = useJwt(axios.create(), {})
export default jwt
